<?php

namespace Database\Seeders\Demo;

use App\Lib\Audit;
use App\Lib\DocumentTotals;
use App\Lib\PurchaseBalance;
use App\Models\Inventory\Bin;
use App\Models\Inventory\Grn;
use App\Models\Inventory\GrnLine;
use App\Models\Inventory\InvoiceMatch;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Reservation;
use App\Models\Inventory\Stocktake;
use App\Models\Inventory\StocktakeLine;
use App\Models\Inventory\StockTransfer;
use App\Models\Inventory\StockTransferLine;
use App\Models\Order\PurchaseDetail;
use App\Models\Order\Purchse;
use App\Models\Product\ProductStock;
use App\Models\Sourcing\MaterialBooking;
use App\Models\User;
use App\Models\Warehouse\Warehouse;
use App\Support\Inventory;
use Illuminate\Support\Facades\DB;

/**
 * Materials the buying house books and receives on its direct export orders (D02: on a commission order the factory buys
 * its own materials, so the app refuses a booking there).
 *
 *  - O05 (Lone Star denim, shipped): every BOM item booked, all received into the fabric / trims stores and then sent on to
 *    the factory (a "materials at factories" warehouse); the reservations that held them are released.
 *  - O12 (Anadolu pique polo, in production): fabric, buttons and thread booked (received in part, one booking late);
 *    labels and packing bought on supplier invoices (purchases), received against them and matched to the bills.
 *
 * Everything is written the way the screens write it: documents through the models, stock only through the posting
 * methods of App\Support\Inventory, so the stock on hand is always the sum of the movements.
 */
class InventorySeeder
{
    /** Events as [datetime, sequence, callable]; run in time order so document numbers follow the dates. */
    private array $events = [];

    private array $wh = [];

    private array $bin = [];

    private array $prices = [];

    private array $bookings = [];

    private array $suppliers = [];

    private array $ids = [];

    public function handle(): void
    {
        foreach (Story::PRODUCTS as $p) {
            $this->prices[$p[1]] = (float) $p[6];
        }
        $this->warehouses();
        $this->o05();
        $this->o12();
        usort($this->events, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        foreach ($this->events as [$when, , $fn]) {
            $fn($when);
        }
        $this->check();
    }

    private function ev(string $when, callable $fn): void
    {
        $this->events[] = [$when, count($this->events), $fn];
    }

    private function run(string $who, string $when, callable $fn)
    {
        return SqData::doAs($who, $when, $fn);
    }

    private function p(string $code): int
    {
        return Demo::id('products', 'code', $code);
    }

    private function sup(string $short): int
    {
        return SqData::user($short);
    }

    // ------------------------------------------------------------------ warehouses, bins

    private function warehouses(): void
    {
        $ho = Demo::id('branches', 'code', 'HO');
        $rows = [
            ['WH-FAB', 'Fabric Store, Gazipur', 'fabric', 'Plot 14, Konabari Industrial Area, Gazipur', ['FAB-A1' => 'Rack A1 (woven and denim)', 'FAB-A2' => 'Rack A2 (woven and denim, overflow)', 'FAB-B1' => 'Rack B1 (knit fabric)']],
            ['WH-TRM', 'Trims and Packing Store, Gazipur', 'trims', 'Plot 14, Konabari Industrial Area, Gazipur', ['TRM-R1' => 'Rack R1 (zippers, buttons, thread)', 'TRM-R2' => 'Rack R2 (labels and tags)', 'TRM-R3' => 'Rack R3 (polybags and cartons)']],
            ['WH-SMP', 'Sample Room, Head Office', 'sample_room', 'House 21, Road 11, Banani, Dhaka', ['SMP-S1' => 'Sample shelf 1']],
            ['WH-FAC', 'Materials at factories (sent for production)', 'other', 'Held at the factories named on each order', []],
        ];
        $this->ev('2026-10-16 10:00:00', function ($when) use ($rows, $ho) {
            $this->run('sabbir', $when, function () use ($rows, $ho) {
                foreach ($rows as [$code, $name, $type, $address, $bins]) {
                    $w = Warehouse::create(['name' => $name, 'code' => $code, 'type' => $type, 'branch_id' => $ho, 'address' => $address, 'mobile' => '01711000333',
                        'contact_person_name' => 'Store in-charge', 'contact_person_mobile' => '01711000334', 'status' => 'Active', 'entry_id' => SqData::admin('sabbir')]);
                    $this->wh[$code] = $w->id;
                    foreach ($bins as $bc => $bn) {
                        $this->bin[$bc] = Bin::create(['warehouse_id' => $w->id, 'code' => $bc, 'name' => $bn, 'status' => 'Active', 'entry_id' => SqData::admin('sabbir')])->id;
                    }
                }
            });
        });
    }

    // ------------------------------------------------------------------ BOM -> bookings

    /** The active BOM of an order's style scaled to the order: product code => [product id, qty, uom id, supplier id]. */
    private function bomFor(string $key): array
    {
        $o = SqData::o($key);
        $bom = DB::table('boms')->where('style_id', $o['style_id'])->where('status', 'Active')->orderByDesc('is_active')->orderByDesc('version')->first();
        $out = [];
        $items = DB::table('bom_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->where('i.bom_id', $bom->id)->orderBy('i.id')
            ->get(['p.id as product_id', 'p.code', 'i.consumption', 'i.wastage_pct', 'i.uom_id', 'i.supplier_id']);
        foreach ($items as $i) {
            $out[$i->code] = ['product_id' => (int) $i->product_id, 'qty' => (float) ceil((float) $i->consumption * $o['qty'] * (1 + (float) $i->wastage_pct / 100)),
                'uom_id' => (int) $i->uom_id, 'supplier_id' => (int) $i->supplier_id];
        }

        return $out;
    }

    /** A short supplier tag for lot codes: SUN, RUP, TEE ... */
    private function tag(int $supplierId): string
    {
        return $this->suppliers[$supplierId] ??= substr((string) DB::table('users')->where('id', $supplierId)->value('code'), 4, 3);
    }

    private function book(string $key, string $code, string $when, string $eta): void
    {
        $o = SqData::o($key);
        $bom = $this->bomFor($key)[$code];
        $this->ev($when, function ($when) use ($key, $code, $eta, $o, $bom) {
            $price = $this->prices[$code];
            $b = $this->run('sabbir', $when, fn () => MaterialBooking::create([
                'code' => sprintf('MB-2026-%04d', DB::table('material_bookings')->count() + 1), 'order_id' => $o['id'], 'supplier_id' => $bom['supplier_id'], 'product_id' => $bom['product_id'],
                'qty' => $bom['qty'], 'uom_id' => $bom['uom_id'], 'price' => $price, 'currency_id' => $o['cur_id'], 'exchange_rate' => $o['rate'],
                'base_amount' => round($bom['qty'] * $price * $o['rate'], 2), 'eta' => $eta, 'status' => 'Active', 'entry_id' => SqData::admin('sabbir'),
            ]));
            $this->bookings[$key . ':' . $code] = $b->id;
        });
    }

    // ------------------------------------------------------------------ purchases (supplier invoices in BDT)

    /** A material purchase for an order, written as the Purchase screen writes it, so it posts to the supplier's payable. */
    private function purchase(string $pkey, string $key, string $when, string $supplierShort, string $invoiceNo, array $lines, string $note): void
    {
        $o = SqData::o($key);
        $this->ev($when, function ($when) use ($pkey, $o, $supplierShort, $invoiceNo, $lines, $note) {
            $supplier = $this->sup($supplierShort);
            $this->run('sabbir', $when, function () use ($pkey, $o, $supplier, $invoiceNo, $lines, $note, $when) {
                $previous = (float) User::findOrFail($supplier)->payable($supplier);
                $sub = (float) collect($lines)->sum(fn ($l) => DocumentTotals::line($l[2], $l[1]));
                $purchase = new Purchse(['status' => 'Active', 'entry_id' => SqData::admin('sabbir'), 'previous_due' => $previous]);
                $purchase->fill(DocumentTotals::purchase($sub, []) + [
                    'date' => substr($when, 0, 10), 'supplier_id' => $supplier, 'reference_invoice_no' => $invoiceNo, 'media' => null, 'note' => $note, 'terms' => null,
                    'purchase_type' => 'material', 'order_id' => $o['id'], 'currency_id' => Demo::id('currencies', 'code', 'BDT'), 'exchange_rate' => 1,
                    'branch_id' => Demo::id('branches', 'code', 'HO'),
                ])->save();
                $purchase->pid = 'P000' . $purchase->id;
                $purchase->base_total = $purchase->totalamount;
                $purchase->save();
                $this->ids['purchase:' . $pkey] = $purchase->id;
                foreach ($lines as [$code, $qty, $price]) {
                    $line = $purchase->purchasedetail()->make(['entry_id' => SqData::admin('sabbir')]);
                    $line->fill(['product_id' => $this->p($code), 'price' => $price, 'qty' => $qty, 'amount' => DocumentTotals::line($price, $qty), 'note' => null,
                        'uom_id' => DB::table('products')->where('id', $this->p($code))->value('uom_id')])->save();
                    ProductStock::updateOrCreate(['purchase_detail_id' => $line->id], ['product_id' => $line->product_id, 'qty' => $line->qty, 'stock_id' => 1, 'type' => 'purchase', 'status' => 'Plus', 'entry_id' => SqData::admin('sabbir')]);
                    $this->ids['detail:' . $pkey . ':' . $code] = $line->id;
                }
                PurchaseBalance::refreshAfterEdit($purchase);
            });
        });
    }

    // ------------------------------------------------------------------ GRN against a booking or a purchase

    /**
     * The GRN is made (with its lots and lines) in the morning and posted in the afternoon of the same day.
     * $lines: [[product code, qty, lot code, bin code, purchase key|null]]
     */
    private function receive(string $date, int $supplierId, string $warehouse, ?string $bookingKey, ?string $purchaseKey, string $challan, array $lines): void
    {
        $ref = new \stdClass();
        $this->ev($date . ' 10:30:00', function ($when) use ($ref, $date, $supplierId, $warehouse, $bookingKey, $purchaseKey, $challan, $lines) {
            $ref->id = $this->run('sabbir', $when, function () use ($date, $supplierId, $warehouse, $bookingKey, $purchaseKey, $challan, $lines) {
                $grn = Grn::create(['warehouse_id' => $this->wh[$warehouse], 'supplier_id' => $supplierId, 'purchase_id' => $purchaseKey ? $this->ids['purchase:' . $purchaseKey] : null,
                    'material_booking_id' => $bookingKey ? $this->bookings[$bookingKey] : null, 'received_on' => $date, 'challan_no' => $challan,
                    'status' => 'Active', 'entry_id' => SqData::admin('sabbir')]);
                foreach ($lines as [$product, $qty, $lotCode, $bin, $pk]) {
                    $lot = Lot::firstOrCreate(['product_id' => $this->p($product), 'code' => $lotCode], ['received_on' => $date, 'expires_on' => null, 'status' => 'Active', 'entry_id' => SqData::admin('sabbir')]);
                    $this->ids['lot:' . $product . ':' . $lotCode] = $lot->id;
                    GrnLine::create(['grn_id' => $grn->id, 'product_id' => $this->p($product), 'purchase_detail_id' => $pk ? $this->ids['detail:' . $pk . ':' . $product] : null,
                        'lot_id' => $lot->id, 'bin_id' => $this->bin[$bin], 'qty' => $qty]);
                }

                return $grn->id;
            });
            if ($purchaseKey) {
                $this->ids['grn:' . $purchaseKey] = $ref->id;
            }
        });
        $this->ev($date . ' 15:40:00', function ($when) use ($ref) {
            $this->run('sabbir', $when, function () use ($ref) {
                Inventory::postGrn($ref->id);
                Audit::record('updated', Grn::find($ref->id), ['stage' => 'draft'], ['stage' => 'posted']);
            });
        });
    }

    // ------------------------------------------------------------------ transfers, reservations, counts

    /** A stock transfer; $lines: [[product code, lot code, from bin, to bin|null, qty]]. Posted unless $post is false. */
    private function transfer(string $when, string $from, string $to, string $remarks, array $lines, bool $post = true, string $by = 'sabbir'): void
    {
        $ref = new \stdClass();
        $this->ev($when, function ($when) use ($ref, $from, $to, $remarks, $lines, $by) {
            $ref->id = $this->run($by, $when, function () use ($from, $to, $remarks, $lines, $when, $by) {
                $t = StockTransfer::create(['from_warehouse_id' => $this->wh[$from], 'to_warehouse_id' => $this->wh[$to], 'transfer_on' => substr($when, 0, 10), 'remarks' => $remarks,
                    'status' => 'Active', 'entry_id' => SqData::admin($by)]);
                foreach ($lines as [$product, $lot, $fromBin, $toBin, $qty]) {
                    StockTransferLine::create(['stock_transfer_id' => $t->id, 'product_id' => $this->p($product), 'lot_id' => $this->ids['lot:' . $product . ':' . $lot],
                        'bin_id' => $this->bin[$fromBin], 'to_bin_id' => $toBin ? $this->bin[$toBin] : null, 'qty' => $qty]);
                }

                return $t->id;
            });
        });
        if ($post) {
            $this->ev(substr($when, 0, 10) . ' ' . sprintf('%02d:%02d:00', (int) substr($when, 11, 2) + 2, 15), function ($w) use ($ref, $by) {
                $this->run($by, $w, function () use ($ref) {
                    Inventory::postTransfer($ref->id);
                    Audit::record('updated', StockTransfer::find($ref->id), ['stage' => 'draft'], ['stage' => 'posted']);
                });
            });
        }
    }

    private function reserve(string $when, string $key, string $warehouse, string $product, float $qty, string $remarks, ?string $releaseWhen = null): void
    {
        $ref = new \stdClass();
        $o = SqData::o($key);
        $this->ev($when, function ($when) use ($ref, $o, $warehouse, $product, $qty, $remarks) {
            $ref->id = $this->run('sabbir', $when, fn () => Reservation::create(['product_id' => $this->p($product), 'warehouse_id' => $this->wh[$warehouse], 'order_id' => $o['id'], 'qty' => $qty,
                'remarks' => $remarks, 'status' => 'Active', 'entry_id' => SqData::admin('sabbir')])->id);
        });
        if ($releaseWhen) {
            $this->ev($releaseWhen, function ($when) use ($ref) {
                // What "Release" does on the Reservation page.
                $this->run('sabbir', $when, function () use ($ref) {
                    $r = Reservation::find($ref->id);
                    DB::table('reservations')->where('id', $r->id)->update(['released_at' => now(), 'released_by' => SqData::admin('sabbir'), 'updated_at' => now()]);
                    Audit::record('updated', $r, ['released_at' => null], ['released_at' => now()->toDateTimeString()]);
                });
            });
        }
    }

    /**
     * A stock count of one warehouse: lines filled from the system, the counted quantity typed on each.
     * $diff: product code => counted less system (default 0). Posted by someone else when $postBy is given, else left as a draft.
     */
    private function count(string $date, string $warehouse, string $remarks, array $diff, ?string $postBy, ?string $postWhen): void
    {
        $ref = new \stdClass();
        $this->ev($date . ' 16:00:00', function ($when) use ($ref, $date, $warehouse, $remarks, $diff) {
            $ref->id = $this->run('sabbir', $when, function () use ($date, $warehouse, $remarks, $diff) {
                $s = Stocktake::create(['warehouse_id' => $this->wh[$warehouse], 'counted_on' => $date, 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => SqData::admin('sabbir')]);
                Inventory::fillStocktake($s->id);
                $codes = DB::table('products')->pluck('code', 'id');
                foreach (StocktakeLine::where('stocktake_id', $s->id)->get() as $line) {
                    $line->update(['counted_qty' => (float) $line->system_qty + (float) ($diff[$codes[$line->product_id]] ?? 0)]);
                }

                return $s->id;
            });
        });
        if ($postBy) {
            $this->ev($postWhen, function ($when) use ($ref, $postBy) {
                $this->run($postBy, $when, function () use ($ref, $postBy) {
                    Inventory::postStocktake($ref->id);
                    Audit::record('updated', Stocktake::find($ref->id), ['stage' => 'draft'], ['stage' => 'posted']);
                });
            });
        }
    }

    // ------------------------------------------------------------------ O05: everything booked, received, sent to the factory

    private function o05(): void
    {
        $bom = $this->bomFor('O05');
        $this->book('O05', 'FAB-DEN10', '2026-10-26 10:30:00', '2026-11-02');
        foreach (array_keys($bom) as $code) {
            if ($code !== 'FAB-DEN10') {
                $this->book('O05', $code, '2026-10-29 11:00:00', $code === 'TRM-ZIP5' ? '2026-11-02' : '2026-11-03');
            }
        }

        // Received: denim in two deliveries, the rest in one each.
        $denim = $bom['FAB-DEN10'];
        $sun = $denim['supplier_id'];
        $this->receive('2026-10-30', $sun, 'WH-FAB', 'O05:FAB-DEN10', null, 'SFL/DC/4412', [['FAB-DEN10', 20000, 'SUN-DEN-2610A', 'FAB-A1', null]]);
        $this->receive('2026-11-02', $sun, 'WH-FAB', 'O05:FAB-DEN10', null, 'SFL/DC/4431', [['FAB-DEN10', $denim['qty'] - 20000, 'SUN-DEN-2611A', 'FAB-A2', null]]);
        $bins = ['TRM-ZIP5' => 'TRM-R1', 'TRM-BTN18' => 'TRM-R1', 'TRM-THR402' => 'TRM-R1', 'TRM-LBLM' => 'TRM-R2', 'TRM-LBLC' => 'TRM-R2', 'TRM-HTG' => 'TRM-R2', 'PKG-PLB' => 'TRM-R3', 'PKG-CTN5' => 'TRM-R3'];
        $n = 0;
        $sent = [];
        foreach ($bins as $code => $bin) {
            $n++;
            $b = $bom[$code];
            $date = $code === 'TRM-ZIP5' ? '2026-11-02' : '2026-11-03';
            $lot = $this->tag($b['supplier_id']) . '-' . substr($code, 4, 3) . '-2611A';
            $this->receive($date, $b['supplier_id'], 'WH-TRM', 'O05:' . $code, null, sprintf('DC/%s/%04d', $this->tag($b['supplier_id']), 3100 + $n * 7), [[$code, $b['qty'], $lot, $bin, null]]);
            $sent[] = [$code, $lot, $bin, null, $b['qty']];
        }

        // Held for the order, then released when the goods go to the factory.
        $this->reserve('2026-10-31 11:00:00', 'O05', 'WH-FAB', 'FAB-DEN10', 20000, 'Held for O05 cutting; the rest of the denim is due on 2 Nov.', '2026-11-02 16:30:00');
        $this->reserve('2026-11-02 15:00:00', 'O05', 'WH-TRM', 'TRM-ZIP5', $bom['TRM-ZIP5']['qty'], 'Held for the O05 trims dispatch to Karnaphuli.', '2026-11-04 10:30:00');
        $this->transfer('2026-11-02 17:00:00', 'WH-FAB', 'WH-FAC', 'O05 denim to Karnaphuli for cutting (starts 3 Nov).', [
            ['FAB-DEN10', 'SUN-DEN-2610A', 'FAB-A1', null, 20000], ['FAB-DEN10', 'SUN-DEN-2611A', 'FAB-A2', null, $denim['qty'] - 20000]]);
        $this->transfer('2026-11-04 11:30:00', 'WH-TRM', 'WH-FAC', 'O05 trims and packing to Karnaphuli.', $sent);
    }

    // ------------------------------------------------------------------ O12: part received, labels and packing on supplier bills

    private function o12(): void
    {
        $bom = $this->bomFor('O12');
        $this->book('O12', 'FAB-PQ220', '2026-11-14 10:20:00', '2026-12-09');
        $this->book('O12', 'FAB-RIB', '2026-11-14 10:25:00', '2026-12-08');
        $this->book('O12', 'TRM-BTN18', '2026-11-26 11:30:00', '2026-12-03');
        $this->book('O12', 'TRM-THR402', '2026-11-26 11:35:00', '2026-12-18');

        // Labels and packing are bought on supplier invoices (prices in BDT per piece).
        $lbl = ['TRM-LBLM' => 3.70, 'TRM-LBLC' => 1.50, 'TRM-HTG' => 3.10];
        $pk = ['PKG-PLB' => 1.55, 'PKG-CTN5' => 108.00];
        $this->purchase('P1', 'O12', '2026-11-27 12:00:00', 'TEESTA', 'TLT/INV/2611/0392',
            array_map(fn ($c) => [$c, $bom[$c]['qty'], $lbl[$c]], array_keys($lbl)), 'O12 AG-PO-26-1342: main labels, care labels and hangtags.');
        $this->purchase('P2', 'O12', '2026-11-28 12:00:00', 'RUPSHA', 'RTP/INV/11/2284',
            array_map(fn ($c) => [$c, $bom[$c]['qty'], $pk[$c]], array_keys($pk)), 'O12 AG-PO-26-1342: polybags and export cartons.');

        // Receipts, in the order they came.
        $this->receive('2026-12-03', $bom['TRM-BTN18']['supplier_id'], 'WH-TRM', 'O12:TRM-BTN18', null, 'DHZ/DC/6120', [['TRM-BTN18', $bom['TRM-BTN18']['qty'], 'DHZ-BTN-2612A', 'TRM-R1', null]]);
        $this->receive('2026-12-04', $this->sup('TEESTA'), 'WH-TRM', null, 'P1', 'TLT/DC/5521', [
            ['TRM-LBLM', $bom['TRM-LBLM']['qty'], 'TEE-LBM-2612A', 'TRM-R2', 'P1'], ['TRM-LBLC', $bom['TRM-LBLC']['qty'], 'TEE-LBC-2612A', 'TRM-R2', 'P1'], ['TRM-HTG', $bom['TRM-HTG']['qty'], 'TEE-HTG-2612A', 'TRM-R2', 'P1']]);
        $this->receive('2026-12-05', $bom['TRM-THR402']['supplier_id'], 'WH-TRM', 'O12:TRM-THR402', null, 'KTY/DC/0917', [['TRM-THR402', 2000, 'KUS-THR-2612A', 'TRM-R1', null]]);
        $pq = $bom['FAB-PQ220'];
        $this->receive('2026-12-07', $pq['supplier_id'], 'WH-FAB', 'O12:FAB-PQ220', null, 'SFL/DC/4690', [['FAB-PQ220', 4000, 'SUN-PQ2-2612A', 'FAB-B1', null]]);
        $this->receive('2026-12-08', $this->sup('RUPSHA'), 'WH-TRM', null, 'P2', 'RTP/DC/2230', [
            ['PKG-PLB', $bom['PKG-PLB']['qty'], 'RUP-PLB-2612A', 'TRM-R3', 'P2'], ['PKG-CTN5', $bom['PKG-CTN5']['qty'], 'RUP-CTN-2612A', 'TRM-R3', 'P2']]);
        $this->receive('2026-12-09', $pq['supplier_id'], 'WH-FAB', 'O12:FAB-PQ220', null, 'SFL/DC/4702', [['FAB-PQ220', $pq['qty'] - 4000, 'SUN-PQ2-2612B', 'FAB-B1', null]]);
        $this->receive('2026-12-12', $bom['FAB-RIB']['supplier_id'], 'WH-FAB', 'O12:FAB-RIB', null, 'SFL/DC/4733', [['FAB-RIB', 400, 'SUN-RIB-2612A', 'FAB-B1', null]]);

        // Supplier bills against the GRNs: the label bill is a rounding apart, the packing bill charges cartons above the PO price.
        $this->bill('P1', '2026-12-05 15:00:00', 'TLT/INV/2611/0392', 0.40, 'Bill agrees with the GRN; 40 paisa rounding on the invoice.');
        $this->bill('P2', '2026-12-09 15:00:00', 'RTP/INV/11/2284', 1080.00, 'Supplier billed cartons at 112 against the PO price of 108. Credit note asked for; payment held.');

        // Stock count of the trims store (posted by a second person), a sample-room transfer, reservations, a count and a transfer still to post.
        $this->count('2026-12-09', 'WH-TRM', 'Monthly count of the trims store.', ['TRM-LBLM' => -30, 'TRM-HTG' => -15, 'TRM-BTN18' => -1], 'rubel', '2026-12-10 10:30:00');
        $this->transfer('2026-12-11 12:00:00', 'WH-TRM', 'WH-SMP', 'O12 labels, hangtags, buttons and thread for the pre-production sample (PP approval due 16 Dec).', [
            ['TRM-LBLM', 'TEE-LBM-2612A', 'TRM-R2', 'SMP-S1', 300], ['TRM-LBLC', 'TEE-LBC-2612A', 'TRM-R2', 'SMP-S1', 300], ['TRM-HTG', 'TEE-HTG-2612A', 'TRM-R2', 'SMP-S1', 300],
            ['TRM-BTN18', 'DHZ-BTN-2612A', 'TRM-R1', 'SMP-S1', 2], ['TRM-THR402', 'KUS-THR-2612A', 'TRM-R1', 'SMP-S1', 20]]);
        $this->reserve('2026-12-12 10:30:00', 'O12', 'WH-FAB', 'FAB-PQ220', 6100, 'Held for O12 cutting (starts 20 Dec); sent to Padma after the PP sample is approved.');
        $this->reserve('2026-12-12 10:35:00', 'O12', 'WH-TRM', 'PKG-PLB', 22000, 'Held for O12 packing.');
        $this->reserve('2026-12-12 10:40:00', 'O12', 'WH-TRM', 'PKG-CTN5', 270, 'Held for O12 packing.');
        $this->reserve('2026-12-12 16:30:00', 'O12', 'WH-FAB', 'FAB-RIB', 400, 'Rib collar and cuff for O12; the balance of 287 kg is overdue from the supplier.');
        $this->count('2026-12-14', 'WH-FAB', 'Count of the fabric store before the O12 cutting plan.', ['FAB-PQ220' => -3], null, null);
        $this->transfer('2026-12-15 09:40:00', 'WH-TRM', 'WH-FAC', 'O12 buttons and thread to Padma, to go out with the fabric on the PP sample approval.', [
            ['TRM-BTN18', 'DHZ-BTN-2612A', 'TRM-R1', null, 400], ['TRM-THR402', 'KUS-THR-2612A', 'TRM-R1', null, 1800]], false);
    }

    /** A supplier bill matched to the GRN of a purchase: the difference is what the bill says less what was received. */
    private function bill(string $pkey, string $when, string $billNo, float $over, string $remarks): void
    {
        $this->ev($when, function ($when) use ($pkey, $billNo, $over, $remarks) {
            $this->run('shamima', $when, function () use ($pkey, $billNo, $over, $remarks, $when) {
                $grnId = $this->ids['grn:' . $pkey];
                $value = Inventory::grnValue($grnId);
                InvoiceMatch::create(['purchase_id' => $this->ids['purchase:' . $pkey], 'grn_id' => $grnId, 'bill_no' => $billNo, 'bill_on' => substr($when, 0, 10),
                    'bill_amount' => round($value + $over, 2), 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => SqData::admin('shamima')]);
            });
        });
    }

    // ------------------------------------------------------------------ cross-checks

    private function check(): void
    {
        foreach ($this->bookings as $name => $id) {
            $booked = (float) DB::table('material_bookings')->where('id', $id)->value('qty');
            if (Inventory::received('material_booking_id', $id) > $booked + 0.0005) {
                throw new \RuntimeException("Inventory seed: {$name} received more than booked");
            }
        }
        $neg = DB::table('stock_movements')->whereNull('deleted_at')->groupBy('warehouse_id', 'product_id', 'lot_id', 'bin_id')
            ->selectRaw("warehouse_id, product_id, lot_id, bin_id, sum(case when direction='in' then qty else -qty end) as q")->havingRaw('q < -0.0005')->get();
        if ($neg->isNotEmpty()) {
            throw new \RuntimeException('Inventory seed: negative stock for ' . json_encode($neg));
        }
    }
}
