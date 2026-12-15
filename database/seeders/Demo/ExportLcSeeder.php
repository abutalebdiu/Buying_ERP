<?php

namespace Database\Seeders\Demo;

use App\Support\Logistics;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Stage 6: export documents, logistics and LC / banking.
 *
 * Everything is first planned as a list of dated steps (a timeline) and then played in date order, so document
 * numbers (PI-2026-0001, SHP-..., CI-...), journal numbers and created_at all run in the order things happened.
 * The three planners live in their own classes:
 *   ExportDocsSeeder  proforma invoices, sales contracts, shipments with lines, packing lists, invoices, EXP, COO ...
 *   LogisticsSeeder   bookings, containers, tracking events, freight bills
 *   LcSeeder          bank limits, LCs with amendments, BTB LCs and bills, documents to the bank, discrepancies, packing credit
 *
 * Money posts through the Eloquent models (final invoices, freight bills, BTB bills, packing credit) exactly as on screen.
 */
class ExportLcSeeder extends Seeder
{
    /** @var array<int, array{date: string, prio: int, seq: int, fn: \Closure}> */
    private array $queue = [];

    /** @var array<string, object> order key (O01..O20) => orders row */
    public array $o = [];

    /** @var array<string, \Illuminate\Support\Collection> order key => order lines (with style_no, colour) */
    public array $lines = [];

    /** @var array<string, \Illuminate\Support\Collection> order key => order deliveries */
    public array $dl = [];

    /** @var array<string, string|null> order key => the T&A actual ex-factory date */
    public array $exfac = [];

    /** @var array<string, array<string, mixed>> kind => key => id (filled while the timeline plays) */
    public array $id = [];

    private array $memo = [];

    public function run(): void
    {
        Demo::boot();
        $started = microtime(true);
        DB::transaction(function () {
            $this->load();
            (new LcSeeder())->register($this);
            (new ExportDocsSeeder())->register($this);
            $this->play();
            $this->verify();
        });
        $this->report(microtime(true) - $started);
    }

    // ------------------------------------------------------------------ the timeline

    /** Plan a step for a date. Steps of one day run in order of $prio, then in the order they were planned. */
    public function at(string $date, int $prio, \Closure $fn): void
    {
        $this->queue[] = ['date' => $date, 'prio' => $prio, 'seq' => count($this->queue), 'fn' => $fn];
    }

    private function play(): void
    {
        usort($this->queue, fn ($a, $b) => [$a['date'], $a['prio'], $a['seq']] <=> [$b['date'], $b['prio'], $b['seq']]);
        $tick = [];
        foreach ($this->queue as $e) {
            if ($e['date'] > Demo::TODAY) {
                throw new \RuntimeException('Demo seed: a step is planned after today: ' . $e['date']);
            }
            $k = $tick[$e['date']] = ($tick[$e['date']] ?? -1) + 1;
            $time = sprintf('%02d:%02d:00', min(9 + intdiv($k, 6), 19), ($k % 6) * 9 + 3);
            Demo::at($e['date'] . ' ' . $time, $e['fn']);
        }
    }

    // ------------------------------------------------------------------ what the stage reads

    private function load(): void
    {
        foreach (Story::ORDERS as $key => $def) {
            $row = DB::table('orders')->where('po_number', $def['po'])->first();
            if (! $row) {
                throw new \RuntimeException("Demo seed: order {$key} ({$def['po']}) is missing; run the earlier stages first.");
            }
            $this->o[$key] = $row;
            $this->lines[$key] = DB::table('order_details as d')->join('styles as s', 's.id', '=', 'd.style_id')->leftJoin('colors as c', 'c.id', '=', 'd.color_id')
                ->where('d.order_id', $row->id)->whereNull('d.deleted_at')->orderBy('d.id')->get(['d.*', 's.style_no', 'c.code as color_code', 'c.name as color_name']);
            $this->dl[$key] = DB::table('order_deliveries')->where('order_id', $row->id)->whereNull('deleted_at')->orderBy('id')->get();
            $this->exfac[$key] = DB::table('ta_tasks')->where('order_id', $row->id)->where('name', 'Ex-factory')->value('actual_on');
        }
    }

    // ------------------------------------------------------------------ helpers the planners share

    public function admin(string $username): int
    {
        return Demo::id('admins', 'username', $username);
    }

    /** Run a step as another admin (so entry_id, finalized_by and the journal's posted_by name the right person). */
    public function as(string $username, \Closure $fn)
    {
        Auth::guard('admin')->loginUsingId($this->admin($username));
        try {
            return $fn();
        } finally {
            Auth::guard('admin')->loginUsingId(1);
        }
    }

    public function party(string $code): int
    {
        return Demo::id('users', 'code', $code);
    }

    public function cur(string $code): int
    {
        return Demo::id('currencies', 'code', $code);
    }

    public function rate(string $currency, string $date): float
    {
        if ($currency === 'BDT') {
            return 1.0;
        }
        $id = $this->cur($currency);
        $row = DB::table('exchange_rates')->where('currency_id', $id)->where('rate_date', '<=', $date)->orderByDesc('rate_date')->value('rate');

        return (float) ($row ?: DB::table('exchange_rates')->where('currency_id', $id)->orderBy('rate_date')->value('rate'));
    }

    public function currencyOf(string $key): string
    {
        return Story::ORDERS[$key]['cur'];
    }

    /** What an order is worth now (the lines at their buyer price). */
    public function orderValue(string $key): float
    {
        return round((float) $this->lines[$key]->sum(fn ($l) => (float) $l->qty * (float) $l->price), 2);
    }

    /** The commission inside an order's value, for the LC's net FOB (percent of value, or per piece). */
    public function commissionOf(string $key): float
    {
        $o = $this->o[$key];
        if (! $o->commission_basis || (float) $o->commission_rate <= 0) {
            return 0.0;
        }

        return round($o->commission_basis === 'percent'
            ? $this->orderValue($key) * (float) $o->commission_rate / 100
            : (float) $this->lines[$key]->sum('qty') * (float) $o->commission_rate, 2);
    }

    public function termName(string $key): string
    {
        return (string) DB::table('payment_terms')->where('id', $this->o[$key]->payment_term_id)->value('name');
    }

    /**
     * Dates of one shipment's paperwork. E = ex-factory (from the T&A), S = B/L date (the story's ship date).
     * ci = invoice, exp = EXP issued, boe = bill of export, gate = gated in, si = shipping instruction, prep = shipment made, book = booked.
     */
    public function dates(string $key): array
    {
        if (isset($this->memo['dates'][$key])) {
            return $this->memo['dates'][$key];
        }
        $def = Story::ORDERS[$key];
        $first = $this->dl[$key]->first();
        $E = $this->exfac[$key] ?: $first->ex_factory_on;
        $S = $def['ship'] ?? $first->etd;
        $D = (int) Carbon::parse($E)->diffInDays(Carbon::parse($S), false);
        $d = [
            'E' => $E, 'S' => $S, 'D' => $D,
            'prep' => Demo::day($E, -9), 'book' => Demo::day($E, -8), 'si' => Demo::day($E, -3),
            'ci' => $E, 'exp' => $D >= 2 ? Demo::day($E, 1) : $E,
            'boe' => $D >= 3 ? Demo::day($S, -1) : $S,
            'gate' => $D >= 3 ? Demo::day($S, -1) : $S,
        ];

        return $this->memo['dates'][$key] = $d;
    }

    // ------------------------------------------------------------------ packing: cartons, volume, containers

    /** product key => [pieces in a full carton, carton size cm, net kg per piece] */
    private const PACK = [
        'TSH' => [60, '60x40x35', 0.18], 'LGG' => [100, '60x40x30', 0.20], 'POL' => [48, '60x40x35', 0.27], 'HDY' => [24, '70x45x40', 0.55],
        'JNS' => [24, '70x45x40', 0.62], 'JKT' => [12, '75x50x45', 0.85], 'CHN' => [24, '70x45x40', 0.45], 'KTS' => [100, '55x38x35', 0.13],
    ];

    public function packSpec(string $styleNo): array
    {
        return self::PACK[Story::STYLES[$styleNo][2]] ?? [48, '60x40x35', 0.3];
    }

    /**
     * The cartons of a whole order's lines packed per size from the size breakdown: full cartons plus one part carton
     * for what is left of each size. Returns rows for the packing list and the totals the shipment needs.
     */
    public function pack(string $key): array
    {
        if (isset($this->memo['pack'][$key])) {
            return $this->memo['pack'][$key];
        }
        $rows = [];
        $perLine = [];
        $pcs = [];
        $cbm = 0.0;
        $no = 1;
        foreach ($this->lines[$key] as $line) {
            [$per, $dims, $kg] = $this->packSpec($line->style_no);
            $vol = (float) \App\Support\Export::cbmPerCarton($dims);
            $sizes = DB::table('order_size_breakdowns as b')->join('sizes as z', 'z.id', '=', 'b.size_id')->where('b.order_detail_id', $line->id)
                ->orderBy('b.id')->get(['z.code', 'b.qty']);
            $count = 0;
            $sum = 0;
            foreach ($sizes as $sz) {
                $q = (int) $sz->qty;
                $full = intdiv($q, $per);
                $rest = $q - $full * $per;
                foreach (array_filter([[$full, $per], [$rest > 0 ? 1 : 0, $rest]], fn ($p) => $p[0] > 0) as [$n, $p]) {
                    $net = round($p * $kg, 3);
                    $rows[] = ['line' => $line->id, 'size' => $sz->code, 'from' => $no, 'to' => $no + $n - 1, 'pcs' => $p, 'net' => $net, 'gross' => round($net + 1.1, 3), 'dims' => $dims, 'n' => $n];
                    $no += $n;
                    $count += $n;
                    $sum += $n * $p;
                    $cbm += $n * $vol;
                }
            }
            $perLine[$line->id] = $count;
            $pcs[$line->id] = $sum;
        }

        return $this->memo['pack'][$key] = ['rows' => $rows, 'perLine' => $perLine, 'pcs' => $pcs, 'cartons' => $no - 1, 'cbm' => round($cbm, 3)];
    }

    /** Carton count and volume for part of an order (a drop of O11, or a planned shipment not packed yet). */
    public function estimate(string $key, array $qtyByLine): array
    {
        $cartons = [];
        $cbm = 0.0;
        foreach ($this->lines[$key] as $line) {
            if (! isset($qtyByLine[$line->id])) {
                continue;
            }
            [$per, $dims] = $this->packSpec($line->style_no);
            $n = (int) ceil($qtyByLine[$line->id] / $per);
            $cartons[$line->id] = $n;
            $cbm += $n * \App\Support\Export::cbmPerCarton($dims);
        }

        return ['perLine' => $cartons, 'cartons' => array_sum($cartons), 'cbm' => round($cbm, 3)];
    }

    /** Containers for a volume: full 40' high cubes, then the smallest box that holds what is left. [[size, cbm], ...] */
    public function containersFor(float $cbm): array
    {
        $out = [];
        $left = $cbm;
        while ($left > 76.3) {
            $out[] = ['40HC', 72.5];
            $left = round($left - 72.5, 3);
        }
        if ($left > 0) {
            $out[] = [$left <= 31.5 ? '20GP' : ($left <= 64 ? '40GP' : '40HC'), $left];
        }

        return $out;
    }

    /** A valid ISO 6346 container number for an invented owner code. */
    public function containerNo(string $owner, int $serial): string
    {
        $first = $owner . str_pad((string) $serial, 6, '0', STR_PAD_LEFT);

        return $first . Logistics::checkDigit($first);
    }

    // ------------------------------------------------------------------ checks and the printout

    private function verify(): void
    {
        $problems = [];
        // Shipment lines never exceed the order line (plus tolerance).
        foreach (DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')->join('orders as o', 'o.id', '=', 'd.order_id')
            ->selectRaw('l.order_detail_id, sum(l.qty) as q, max(d.qty) as oq, max(o.tolerance_pct) as tol')->groupBy('l.order_detail_id')->get() as $r) {
            if ((float) $r->q > (float) $r->oq * (1 + (float) $r->tol / 100) + 0.0005) {
                $problems[] = "shipment qty over order qty on line {$r->order_detail_id}";
            }
        }
        // Invoice totals equal the sum of their lines, and a final invoice equals what its shipment carries.
        foreach (DB::table('commercial_invoices')->whereNull('deleted_at')->get() as $ci) {
            $sum = round((float) DB::table('ci_lines')->where('commercial_invoice_id', $ci->id)->sum('amount'), 4);
            if (abs($sum - (float) $ci->total) > 0.005) {
                $problems[] = "CI {$ci->code} total {$ci->total} is not the sum of its lines {$sum}";
            }
            $fob = round((float) DB::table('shipment_lines')->where('shipment_id', $ci->shipment_id)->sum('fob_value'), 4);
            if ($ci->stage === 'final' && abs($fob - (float) $ci->total) > 0.005) {
                $problems[] = "CI {$ci->code} total {$ci->total} differs from shipment FOB {$fob}";
            }
            if (abs((float) $ci->base_total - round((float) $ci->total * (float) $ci->exchange_rate, 2)) > 0.011) {
                $problems[] = "CI {$ci->code} base total is off";
            }
        }
        // Packing list cartons carry exactly the shipment's pieces.
        foreach (DB::table('packing_lists')->whereNull('deleted_at')->get() as $pl) {
            $packed = (float) DB::table('cartons')->where('packing_list_id', $pl->id)->sum(DB::raw('(carton_to - carton_from + 1) * pcs_per_carton'));
            $carried = (float) DB::table('shipment_lines')->where('shipment_id', $pl->shipment_id)->sum('qty');
            if (abs($packed - $carried) > 0.0005) {
                $problems[] = "PL {$pl->code} packs {$packed} pcs, the shipment carries {$carried}";
            }
            $sum = (int) DB::table('cartons')->where('packing_list_id', $pl->id)->sum(DB::raw('carton_to - carton_from + 1'));
            if ($sum !== (int) $pl->total_cartons) {
                $problems[] = "PL {$pl->code} carton count is off";
            }
        }
        // Every LC covers the orders put on it, within its tolerance.
        foreach (DB::table('lcs')->whereNull('deleted_at')->get() as $lc) {
            $terms = \App\Support\Lc::terms($lc);
            $on = \App\Support\Lc::ordersOnLc((int) $lc->id);
            if ($on > \App\Support\Lc::limit($lc, $terms['amount']) + 0.005) {
                $problems[] = "LC {$lc->lc_no} carries orders worth {$on}, over its limit";
            }
            if ($terms['expires_on'] && $terms['last_ship_on'] && $terms['expires_on'] < $terms['last_ship_on']) {
                $problems[] = "LC {$lc->lc_no} expires before its last shipment date";
            }
        }
        // Journals balance.
        foreach (DB::table('journal_entries as e')->join('journal_lines as l', 'l.journal_entry_id', '=', 'e.id')
            ->selectRaw('e.id, e.entry_no, sum(l.debit) as d, sum(l.credit) as c')->groupBy('e.id', 'e.entry_no')->get() as $j) {
            if (abs((float) $j->d - (float) $j->c) > 0.005) {
                $problems[] = "Journal {$j->entry_no} does not balance";
            }
        }
        if ($problems) {
            throw new \RuntimeException("Demo seed checks failed:\n - " . implode("\n - ", $problems));
        }
    }

    private function report(float $seconds): void
    {
        $tables = ['sales_contracts', 'sales_contract_orders', 'proforma_invoices', 'shipments', 'shipment_lines', 'commercial_invoices', 'ci_lines', 'packing_lists', 'cartons',
            'coo_records', 'shipping_instructions', 'doc_checklists', 'exp_forms', 'export_declarations', 'permits', 'bookings', 'containers', 'shipment_events', 'freight_bills',
            'lcs', 'lc_orders', 'lc_amendments', 'btb_lcs', 'btb_acceptances', 'lc_document_submissions', 'discrepancies', 'bank_facilities', 'export_loans'];
        $out = ["ExportLcSeeder finished in " . round($seconds, 1) . ' s'];
        foreach ($tables as $t) {
            $out[] = str_pad($t, 26) . DB::table($t)->count();
        }
        $je = DB::table('journal_entries')->count();
        $out[] = str_pad('journal_entries (all)', 26) . $je . '   lines ' . DB::table('journal_lines')->count();
        foreach (DB::table('journal_entries')->selectRaw('source_type, count(*) n, sum(total) t')->groupBy('source_type')->orderBy('source_type')->get() as $r) {
            $out[] = '   ' . str_pad($r->source_type, 22) . str_pad((string) $r->n, 4) . number_format((float) $r->t, 2);
        }
        $this->command ? $this->command->getOutput()->writeln(implode("\n", $out)) : print(implode("\n", $out) . "\n");
    }
}
