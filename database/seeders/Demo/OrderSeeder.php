<?php

namespace Database\Seeders\Demo;

use App\Lib\Audit;
use App\Lib\OrderBalance;
use App\Models\Merchandising\CommissionShare;
use App\Models\Merchandising\OrderDelivery;
use App\Models\Merchandising\OrderSizeBreakdown;
use App\Models\Merchandising\TaTask;
use App\Models\Order\Order;
use App\Models\Order\OrderDetail;
use App\Models\Order\Quotation;
use App\Support\Commission;
use App\Support\OrderMerch;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Stage 4: the twenty buyer orders, built the way the Order Board builds them: lines per style and colour, the
 * commission fixed at confirmation, deliveries, size breakdowns, T&A plans with what was done on time and late,
 * revisions of confirmed orders and commission shares.
 */
class OrderSeeder extends Seeder
{
    /** Share of each size in a line, by size set. */
    private const CURVES = [
        'Adult tops XS-XXL' => [8, 22, 30, 22, 13, 5], 'Men tops S-3XL' => [12, 28, 30, 18, 9, 3], 'Waist 28-38' => [8, 16, 24, 26, 18, 8],
        'Kids 2-12 years' => [10, 18, 22, 22, 16, 12], 'Women S-XL' => [20, 34, 28, 18],
    ];

    public function run(): void
    {
        Demo::boot();
        $keys = array_keys(Story::ORDERS);
        usort($keys, fn ($a, $b) => [Story::ORDERS[$a]['date'], $a] <=> [Story::ORDERS[$b]['date'], $b]);
        DB::transaction(function () use ($keys) {
            foreach ($keys as $key) {
                $this->order($key, Story::ORDERS[$key]);
            }
            $this->revisionsAndShares();
        });
    }

    private function order(string $key, array $o): void
    {
        $buyer = Demo::id('users', 'short_company_name', $o['buyer']);
        $buyerRow = DB::table('users')->where('id', $buyer)->first();
        $gm = Demo::id('admins', 'username', 'farhana');
        $firstStyle = $o['lines'][0][0];
        $styleDef = Story::STYLES[$firstStyle];
        $styleId = Demo::id('styles', 'style_no', $firstStyle);
        $offer = null;
        if ($o['from'] === 'offer') {
            $used = Order::whereNotNull('quotation_id')->pluck('quotation_id');
            $offer = Quotation::where('customer_id', $buyer)->where('approval_status', 'Approved')->whereNotIn('id', $used)
                ->whereHas('quotationdetail', fn ($q) => $q->where('style_id', $styleId))->orderBy('id')->first();
        }
        $rate = MerchSeeder::rate($o['cur'], $o['date']);
        $brandId = DB::table('buyer_brands')->where('buyer_id', $buyer)->where('name', $styleDef[1])->value('id');
        $poDate = Demo::day($o['date'], -mt_rand(0, 2));

        $order = Demo::at($o['date'] . ' 10:20:00', function () use ($o, $buyer, $gm, $offer, $rate, $brandId, $poDate, $key) {
            $order = new Order([
                'date' => $o['date'], 'po_number' => $o['po'], 'po_date' => $poDate, 'customer_id' => $buyer, 'status' => 'Active', 'order_status' => 'Draft', 'entry_id' => $gm, 'revision' => 0,
                'discount_type' => 'Fixed', 'vat_type' => 'Fixed', 'ait_type' => 'Fixed', 'discount' => 0, 'vat' => 0, 'ait' => 0, 'discount_amount' => 0, 'vat_amount' => 0, 'ait_amount' => 0,
                'purchase_amount' => 0, 'previous_due' => 0, 'return_amount' => 0, 'return_purchase_amount' => 0, 'payment_status' => 'Unpaid',
                'business_model' => $o['model'], 'money_path' => $o['path'], 'season_id' => Demo::id('seasons', 'code', $o['season']), 'buyer_brand_id' => $brandId,
                'merchandiser_id' => Demo::id('employees', 'emp_id', $o['merch']), 'currency_id' => Demo::id('currencies', 'code', $o['cur']), 'exchange_rate' => $rate,
                'incoterm_id' => Demo::id('incoterms', 'code', 'FOB'), 'payment_term_id' => Demo::id('payment_terms', 'code', $o['term']),
                'loading_port_id' => Demo::id('ports', 'code', 'BDCGP'), 'destination_port_id' => Demo::id('ports', 'code', $o['dest']), 'ship_mode' => 'sea', 'tolerance_pct' => 5,
                'branch_id' => Demo::id('branches', 'code', 'HO'), 'cost_center_id' => Demo::id('cost_centers', 'code', 'CC-MER'),
                'note' => $key === 'O20' ? 'Kids programme; buyer cut the programme after a retail forecast review.' : ($key === 'O11' ? 'Two deliveries; the first one is for the pre-Christmas drop.' : null),
            ]);
            if ($offer) {
                $order->quotation_id = $offer->id;
            }
            $order->save();
            $order->oid = 'ORD-' . (DB::table('users')->where('id', $buyer)->value('short_company_name') ?: $buyer) . '-' . date('Y', strtotime($o['date'])) . '-' . $order->id;
            $order->save();
            Audit::record('created', $order, null, ['from' => $offer ? 'price offer #' . $offer->id : 'new']);

            return $order;
        });

        // Lines: one per style and colour; the quantity of a style is split over its colours by weight, in whole hundreds.
        $lineIds = [];
        foreach ($o['lines'] as [$styleNo, $colours, $qty]) {
            $def = Story::STYLES[$styleNo];
            $style = Demo::id('styles', 'style_no', $styleNo);
            $factory = Demo::id('users', 'short_company_name', $def[10]);
            $price = Story::buyerPrice($styleNo);
            $fprice = Story::factoryPrice($o['buyer'], $styleNo, $o['model']);
            $left = $qty;
            $i = 0;
            foreach ($colours as $col => $w) {
                $i++;
                $q = $i === count($colours) ? $left : (int) (round($qty * $w / 100 / 100) * 100);
                $left -= $q;
                $lineIds[] = Demo::at($o['date'] . ' 10:35:00', fn () => OrderDetail::create([
                    'order_id' => $order->id, 'product_id' => DB::table('styles')->where('id', $style)->value('product_id'), 'style_id' => $style, 'color_id' => Demo::id('colors', 'code', $col),
                    'uom_id' => Demo::id('uoms', 'code', 'PCS'), 'qty' => $q, 'price' => $price, 'buyer_price' => $price, 'amount' => round($q * $price, 2), 'factory_id' => $factory, 'factory_price' => $fprice,
                    'ship_on' => $o['ex'], 'purchase_price' => 0, 'purchase_total' => 0, 'paymentstatus' => 'Unpaid', 'delivery_qty' => 0, 'pending_qty' => $q, 'status' => 'Active', 'entry_id' => $gm,
                ])->id);
            }
        }
        $order->refresh();
        $sub = round((float) $order->orderdetail()->get(['qty', 'price'])->sum(fn ($l) => (float) $l->qty * (float) $l->price), 2);
        $order->forceFill(['sub_total' => $sub, 'totalamount' => $sub])->save();
        OrderMerch::refresh($order);
        OrderBalance::refresh($order);

        $this->sizes($order, $o);
        $this->deliveries($order, $o);

        if (isset($o['conf'])) {
            $this->confirm($order, $o, $gm);
            $this->taPlan($order, $o);
        }
        $this->moveOn($order, $o);
    }

    /** Size breakdown of every line, summing to the line's quantity. */
    private function sizes(Order $order, array $o): void
    {
        foreach ($order->orderdetail()->get() as $line) {
            $style = DB::table('styles')->where('id', $line->style_id)->first();
            $set = DB::table('size_sets')->where('id', $style->size_set_id)->first();
            $sizeIds = DB::table('size_set_items')->where('size_set_id', $set->id)->orderBy('sort')->pluck('size_id')->all();
            $curve = self::CURVES[$set->name];
            $left = (int) $line->qty;
            foreach ($sizeIds as $i => $sizeId) {
                $q = $i === count($sizeIds) - 1 ? $left : (int) round($line->qty * $curve[$i] / 100 / 12) * 12;
                $q = min($q, $left);
                $left -= $q;
                Demo::at($o['date'] . ' 11:10:00', fn () => OrderSizeBreakdown::create(['order_detail_id' => $line->id, 'color_id' => $line->color_id, 'size_id' => $sizeId, 'qty' => $q, 'price' => $line->price]));
            }
        }
    }

    /** One delivery per line; O11 ships half of each line in two drops. */
    private function deliveries(Order $order, array $o): void
    {
        foreach ($order->orderdetail()->get() as $line) {
            $parts = isset($o['split']) ? [$o['split'][0], $o['split'][1]] : [$o['ex']];
            $first = isset($o['split']) ? round($line->qty * 0.5, 0) : (float) $line->qty;
            foreach ($parts as $k => $ex) {
                $qty = $k === 0 ? $first : (float) $line->qty - $first;
                $etd = ! empty($o['ship']) && $k === 0 ? $o['ship'] : Demo::day($ex, 4);
                Demo::at($o['date'] . ' 11:40:00', fn () => OrderDelivery::create(['order_id' => $order->id, 'order_detail_id' => $line->id, 'delivery_no' => $k + 1, 'ex_factory_on' => $ex, 'etd' => $etd, 'qty' => $qty,
                    'ship_mode' => 'sea', 'destination_port_id' => $order->destination_port_id, 'status' => 'Active']));
            }
        }
        // delivery_no must be unique per order: renumber across lines (1..n in id order).
        foreach (DB::table('order_deliveries')->where('order_id', $order->id)->orderBy('id')->get() as $i => $d) {
            DB::table('order_deliveries')->where('id', $d->id)->update(['delivery_no' => $i + 1]);
        }
    }

    /** What the Confirm button does: the commission is fixed from the buyer's agreement and copied onto the order and its lines. */
    private function confirm(Order $order, array $o, int $gm): void
    {
        Demo::at($o['conf'] . ' 15:05:00', function () use ($order, $o, $gm) {
            $agency = $o['model'] === 'agency';
            $lines = $order->orderdetail()->get();
            $terms = $agency ? Commission::resolve($order->customer_id, $lines->first()->style_id, (float) $lines->sum('qty'), $order->date) : null;
            if ($terms) {
                $order->fill(['commission_basis' => $terms['basis'], 'commission_rate' => $terms['rate'], 'commission_agreement_id' => $terms['agreement']->id]);
            }
            foreach ($lines as $line) {
                if ($agency) {
                    $t = Commission::resolve($order->customer_id, $line->style_id, $line->qty, $order->date, $line->factory_id);
                    $line->forceFill(['commission_basis' => $t['basis'] ?? $order->commission_basis, 'commission_rate' => $t['rate'] ?? $order->commission_rate])->save();
                }
            }
            $order->forceFill(['order_status' => 'Confirmed', 'confirmed_at' => now(), 'confirmed_by' => $gm, 'revision' => 0])->save();
            OrderMerch::refresh($order);
            Audit::record('updated', $order, ['order_status' => 'Draft'], ['order_status' => 'Confirmed']);
        });
    }

    /** The T&A plan from the template, then what was done by today: mostly on time, a few late with a reason. */
    private function taPlan(Order $order, array $o): void
    {
        $tpl = DB::table('ta_templates')->where('name', ['REPEAT' => 'Repeat order, no sampling', 'DIRECT' => 'Direct export order'][$o['tpl']] ?? 'Commission order, with sampling')->first();
        $bases = ['order_date' => Carbon::parse($o['date']), 'confirmed_on' => Carbon::parse($o['conf']), 'ex_factory' => Carbon::parse($o['ex'])];
        $delays = DB::table('delay_reasons')->orderBy('id')->pluck('id')->all();
        $cutoff = isset($o['cancelled']) ? $o['cancelled'] : '2026-12-13';
        $responsible = Demo::id('employees', 'emp_id', $o['merch']);
        $sourcing = Demo::id('employees', 'emp_id', 'EMP-007');
        $qc = Demo::id('employees', 'emp_id', 'EMP-008');
        $comm = Demo::id('employees', 'emp_id', 'EMP-010');
        $tasks = DB::table('ta_template_tasks')->where('ta_template_id', $tpl->id)->orderBy('sort')->get();
        // A short lead time squeezes the early tasks: they must still finish about three weeks before the ex-factory date
        // (the inline inspection sits 18 days before it), so the offsets from confirmation are scaled down to fit.
        $fromConf = (int) $tasks->where('base', 'confirmed_on')->max('offset_days');
        $room     = $bases['confirmed_on']->diffInDays($bases['ex_factory']) - 22;
        $squeeze  = $fromConf > 0 && $room < $fromConf ? max(0.2, $room / $fromConf) : 1.0;
        foreach ($tasks as $i => $t) {
            $offset  = $t->base === 'confirmed_on' ? (int) round($t->offset_days * $squeeze) : $t->offset_days;
            $planned = $bases[$t->base]->copy()->addDays($offset);
            $who = str_contains($t->name, 'inspection') ? $qc : (str_contains($t->name, 'booking') || str_contains($t->name, 'in-house') ? $sourcing : (str_contains($t->name, 'Ex-factory') ? $comm : $responsible));
            $actual = null;
            $reason = null;
            $remarks = null;
            if ($planned->toDateString() <= $cutoff) {
                $late = (crc32($o['po'] . $t->name) % 100) < 18;
                $shift = $late ? 3 + crc32($t->name . $o['po']) % 7 : (crc32($t->name) % 3) - 1;
                // Lateness never carries a task past the one after it (inspections, and a squeezed plan).
                if ($t->base === 'ex_factory' && $t->offset_days < 0) {
                    $shift = min($shift, intdiv(-$t->offset_days, 3));
                } elseif ($squeeze < 1.0) {
                    $shift = min($shift, 2);
                }
                $actual = $planned->copy()->addDays($shift);
                if ($actual->toDateString() > $cutoff) {
                    $actual = null;
                } elseif ($late) {
                    $reason = $delays[crc32($t->name . $o['po']) % count($delays)];
                    $remarks = 'Followed up with the factory; revised date agreed.';
                }
                // A closed or shipped order has finished everything it planned.
                if (! $actual && in_array($o['status'], ['Closed', 'Shipped'], true)) {
                    $actual = $planned->copy();
                }
            }
            Demo::at($o['conf'] . ' 15:30:00', fn () => TaTask::create(['order_id' => $order->id, 'ta_template_task_id' => $t->id, 'name' => $t->name, 'planned_on' => $planned->toDateString(),
                'actual_on' => $actual?->toDateString(), 'responsible_id' => $who, 'delay_reason_id' => $reason, 'remarks' => $remarks, 'status' => 'Active']));
        }
    }

    /** Production, shipped, closed or cancelled: the status the story says, with an audit trail. */
    private function moveOn(Order $order, array $o): void
    {
        $steps = ['In production' => ['In production'], 'Shipped' => ['In production', 'Shipped'], 'Closed' => ['In production', 'Shipped', 'Closed']];
        $dates = [
            'In production' => Demo::day($o['conf'] ?? $o['date'], 6),
            'Shipped' => $o['ship'] ?? null,
            'Closed' => isset($o['ship']) ? Demo::day($o['ship'], 21) : null,
        ];
        $from = 'Confirmed';
        foreach ($steps[$o['status']] ?? [] as $to) {
            $on = min($dates[$to] ?? Demo::TODAY, Demo::TODAY);
            $this->setStatus($order, $from, $to, $on);
            $from = $to;
        }
        if ($o['status'] === 'Cancelled') {
            $this->setStatus($order, 'Confirmed', 'Cancelled', $o['cancelled'], 'Buyer cancelled the programme');
        }
        if (in_array($o['status'], ['Shipped', 'Closed'], true)) {
            // The lines are fully shipped.
            DB::table('order_details')->where('order_id', $order->id)->update(['delivery_qty' => DB::raw('qty'), 'pending_qty' => 0]);
        }
    }

    private function setStatus(Order $order, string $from, string $to, string $on, ?string $reason = null): void
    {
        Demo::at($on . ' 17:00:00', function () use ($order, $from, $to, $reason) {
            $order->forceFill(['order_status' => $to, 'edit_id' => 1, 'edit_at' => now()])->save();
            Audit::record('updated', $order, ['order_status' => $from], ['order_status' => $to, 'reason' => $reason]);
        });
    }

    /** Changes to confirmed orders are kept as revisions; two are approved by a second person. Commission shares for three orders. */
    private function revisionsAndShares(): void
    {
        $by = fn ($po) => Order::where('po_number', $po)->first();
        $jahangir = Demo::id('admins', 'username', 'jahangir');
        $sabbir = Demo::id('admins', 'username', 'sabbir');

        // O08: the buyer lifted the price on the indigo line after a wash change.
        $o = $by('IM-26-0463');
        Demo::at('2026-11-09 12:00:00', function () use ($o, $jahangir) {
            $before = OrderMerch::snapshot($o);
            $line = $o->orderdetail()->orderBy('id')->first();
            $line->forceFill(['price' => (float) $line->price + 0.30, 'buyer_price' => (float) $line->price + 0.30, 'amount' => round((float) $line->qty * ((float) $line->price + 0.30), 2)])->save();
            $sub = round((float) $o->orderdetail()->get(['qty', 'price'])->sum(fn ($l) => (float) $l->qty * (float) $l->price), 2);
            $o->forceFill(['sub_total' => $sub, 'totalamount' => $sub])->save();
            OrderMerch::refresh($o);
            OrderBalance::refresh($o);
            $rev = OrderMerch::recordRevision($o, $before, 'Buyer accepted +0.30 per piece for the stone-wash change');
            $rev?->forceFill(['approved_by' => $jahangir])->save();
        });

        // O10: ex-factory dates moved a week because the fleece arrived late; shipping tolerance widened to 7%.
        $o = $by('TH-PO-90577');
        Demo::at('2026-11-30 12:00:00', function () use ($o, $sabbir) {
            $before = OrderMerch::snapshot($o);
            DB::table('order_details')->where('order_id', $o->id)->update(['ship_on' => '2027-01-08']);
            $o->forceFill(['tolerance_pct' => 7])->save();
            OrderMerch::refresh($o);
            $rev = OrderMerch::recordRevision($o, $before, 'Fleece delayed at the mill; buyer agreed a later ex-factory date and 7% tolerance');
            $rev?->forceFill(['approved_by' => $sabbir])->save();
        });

        // O14: the buyer wants it faster; the ship mode change waits for a second person to approve.
        $o = $by('RK-B-88402');
        Demo::at('2026-12-07 12:00:00', function () use ($o) {
            $before = OrderMerch::snapshot($o);
            $o->forceFill(['ship_mode' => 'sea_air'])->save();
            OrderMerch::refresh($o);
            OrderMerch::recordRevision($o, $before, 'Buyer asked for faster delivery: sea-air through Dubai');
        });

        // Commission shares: the sourcing agent on two orders and a merchandiser's incentive on one.
        $agent = Demo::id('users', 'code', 'AGT-SOU');
        Demo::at('2026-10-30 12:00:00', fn () => CommissionShare::create(['order_id' => $by('IM-26-0457')->id, 'party_type' => 'agent', 'party_id' => $agent, 'basis' => 'percent', 'rate' => 20, 'status' => 'Active']));
        Demo::at('2026-11-02 12:00:00', fn () => CommissionShare::create(['order_id' => $by('NF-4500231')->id, 'party_type' => 'agent', 'party_id' => $agent, 'basis' => 'per_piece', 'rate' => 0.01, 'status' => 'Active']));
        Demo::at('2026-11-12 12:00:00', fn () => CommissionShare::create(['order_id' => $by('BV-ORD-2610-41')->id, 'party_type' => 'employee', 'party_id' => Demo::id('employees', 'emp_id', 'EMP-004'), 'basis' => 'percent', 'rate' => 10, 'status' => 'Active']));
    }
}
