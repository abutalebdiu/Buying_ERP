<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Export documents, EXP & customs (design 7.9, Decisions Master D07, D08, D09).
 *
 * A shipment carries order lines of one buyer. Its documents hang off it: commercial invoices
 * (draft, then final), packing lists with carton ranges, certificates of origin, shipping
 * instructions, the bank document checklist, the EXP form and the bill of export.
 *
 * Quantities never go past the order: a shipment line holds at most the order line plus the
 * order's ship tolerance, less what other shipments already carry; an invoice line at most what
 * its shipment carries; cartons at most what the shipment carries. Once shipped, a shipment's lines
 * and cartons are fixed and the EXP clock runs from the bill of lading date (D07: 14 days to the
 * bank, 4 months for the money; both are settings, because the circular changes).
 *
 * In the buying-house model the factory is the exporter, so EXP and LC records are tracking only.
 * Nothing here posts to the ledger.
 */
class Export
{
    public const SHIPMENT_STAGES = ['draft' => 'Draft', 'shipped' => 'Shipped', 'cancelled' => 'Cancelled'];

    public const CI_STAGES = ['draft' => 'Draft', 'final' => 'Final'];

    public const STAGE_COLORS = ['draft' => 'secondary', 'shipped' => 'success', 'final' => 'success', 'cancelled' => 'danger'];

    /** Document number prefix per table. */
    public const PREFIXES = [
        'sales_contracts' => 'SC', 'proforma_invoices' => 'PI', 'shipments' => 'SHP',
        'commercial_invoices' => 'CI', 'packing_lists' => 'PL', 'bookings' => 'BKG',
        'lc_document_submissions' => 'DS', 'export_loans' => 'PC',
    ];

    public const COO_TYPES = [
        'coo' => 'Certificate of Origin (chamber)', 'gsp_form_a' => 'GSP Form A', 'rex' => 'REX statement on origin',
        'cptpp' => 'Other preferential origin', 'non_preferential' => 'Non-preferential origin',
    ];

    public const DOC_TYPES = [
        'commercial_invoice' => 'Commercial invoice', 'packing_list' => 'Packing list', 'bill_of_lading' => 'Bill of lading / AWB',
        'certificate_of_origin' => 'Certificate of origin / GSP', 'exp_form' => 'EXP form', 'bill_of_export' => 'Bill of export (customs)',
        'bill_of_exchange' => 'Bill of exchange (draft)', 'beneficiary_certificate' => 'Beneficiary certificate',
        'inspection_certificate' => 'Inspection certificate', 'insurance' => 'Insurance certificate', 'shipping_advice' => 'Shipping advice', 'other' => 'Other',
    ];

    public const CUSTOMS_STATIONS = [
        'ctg_port' => 'Chattogram Custom House', 'dhaka_icd' => 'ICD Kamalapur, Dhaka', 'dhaka_air' => 'Dhaka Custom House (airport)',
        'benapole' => 'Benapole Custom House', 'mongla' => 'Mongla Custom House', 'pangaon' => 'Pangaon ICT', 'other' => 'Other',
    ];

    public const PERMIT_TYPES = [
        'ud' => 'UD (Utilization Declaration)', 'up' => 'UP (Utilization Permission)', 'export_permit' => 'Export permit',
        'erc' => 'ERC (Export Registration Certificate)', 'irc' => 'IRC (Import Registration Certificate)', 'bond' => 'Bonded warehouse licence',
        'epb' => 'EPB / association membership', 'other' => 'Other',
    ];

    public const PERMIT_FOR = ['shipment' => 'A shipment', 'sales_contract' => 'A sales contract', 'company' => 'The company (licence)'];

    /** Order statuses that may go on a shipment, a PI or a contract. */
    public const SHIP_ORDER_STATUSES = ['Confirmed', 'In production', 'Shipped'];

    public static function nextCode(string $table): string
    {
        $prefix = self::PREFIXES[$table] . '-' . now()->year . '-';
        $last = DB::table($table)->where('code', 'like', $prefix . '%')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    /* ------------------------------------------------------------------ */
    /*  Settings (D07)                                                      */
    /* ------------------------------------------------------------------ */

    protected static function setting(string $key, float $default): float
    {
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');

        return is_numeric($v) && $v > 0 ? (float) $v : $default;
    }

    /** Days from shipment to hand the EXP and documents to the bank; setting export.exp_submit_days, 14. */
    public static function expSubmitDays(): int
    {
        return (int) self::setting('export.exp_submit_days', 14);
    }

    /** Months for the export money to come home; setting export.realization_months, 4. */
    public static function realizationMonths(): int
    {
        return (int) self::setting('export.realization_months', 4);
    }

    /** Warn this many days before a due date; setting export.warn_days, 3. */
    public static function warnDays(): int
    {
        return (int) self::setting('export.warn_days', 3);
    }

    /* ------------------------------------------------------------------ */
    /*  Quantities                                                          */
    /* ------------------------------------------------------------------ */

    /** How much of an order line is on shipments that are not cancelled. */
    public static function shippedQty(int $lineId, ?int $exceptShipmentLine = null, bool $onlyShipped = false): float
    {
        return round((float) DB::table('shipment_lines as l')->join('shipments as s', 's.id', '=', 'l.shipment_id')
            ->where('l.order_detail_id', $lineId)->whereNull('s.deleted_at')
            ->when($onlyShipped, fn ($q) => $q->where('s.stage', 'shipped'), fn ($q) => $q->where('s.stage', '!=', 'cancelled'))
            ->when($exceptShipmentLine, fn ($q) => $q->where('l.id', '!=', $exceptShipmentLine))
            ->sum('l.qty'), 3);
    }

    /** What one shipment carries of an order line. */
    public static function onShipment(int $shipmentId, int $lineId): float
    {
        return round((float) DB::table('shipment_lines')->where('shipment_id', $shipmentId)->where('order_detail_id', $lineId)->sum('qty'), 3);
    }

    /** What the invoices of one shipment already bill of an order line. */
    public static function invoicedQty(int $shipmentId, int $lineId, ?int $exceptCiLine = null): float
    {
        return round((float) DB::table('ci_lines as l')->join('commercial_invoices as c', 'c.id', '=', 'l.commercial_invoice_id')
            ->whereNull('c.deleted_at')->where('c.shipment_id', $shipmentId)->where('l.order_detail_id', $lineId)
            ->when($exceptCiLine, fn ($q) => $q->where('l.id', '!=', $exceptCiLine))->sum('l.qty'), 3);
    }

    /** Pieces in one carton row: number of cartons x pieces per carton. */
    public static function cartonPcs(object $c): float
    {
        return max(0, (int) $c->carton_to - (int) $c->carton_from + 1) * (float) $c->pcs_per_carton;
    }

    /** Pieces of an order line packed in the packing lists of one shipment. */
    public static function packedQty(int $shipmentId, int $lineId, ?int $exceptCarton = null): float
    {
        return round((float) DB::table('cartons as c')->join('packing_lists as p', 'p.id', '=', 'c.packing_list_id')
            ->whereNull('p.deleted_at')->where('p.shipment_id', $shipmentId)->where('c.order_detail_id', $lineId)
            ->when($exceptCarton, fn ($q) => $q->where('c.id', '!=', $exceptCarton))
            ->sum(DB::raw('(c.carton_to - c.carton_from + 1) * c.pcs_per_carton')), 3);
    }

    /** "60x40x30" (cm) as cubic metres per carton; null when it cannot be read. */
    public static function cbmPerCarton(?string $dims): ?float
    {
        if (! $dims || ! preg_match('/^\s*(\d+(?:\.\d+)?)\s*[x×*]\s*(\d+(?:\.\d+)?)\s*[x×*]\s*(\d+(?:\.\d+)?)\s*(cm)?\s*$/iu', $dims, $m)) {
            return null;
        }

        return ((float) $m[1] * (float) $m[2] * (float) $m[3]) / 1000000;
    }

    /** "S:2, M:4" as ['S' => 2, 'M' => 4]; null when it cannot be read. */
    public static function parseRatio(?string $text): ?array
    {
        $text = trim((string) $text);
        if ($text === '') {
            return [];
        }
        $out = [];
        foreach (preg_split('/\s*[,;]\s*/', $text) as $part) {
            if (! preg_match('/^([A-Za-z0-9\/\-]{1,10})\s*[:=]\s*(\d{1,4})$/', trim($part), $m) || (int) $m[2] < 1 || isset($out[strtoupper($m[1])])) {
                return null;
            }
            $out[strtoupper($m[1])] = (int) $m[2];
        }

        return $out;
    }

    public static function ratioLabel($json): string
    {
        $ratio = is_array($json) ? $json : json_decode((string) $json, true);
        if (! is_array($ratio) || ! $ratio) {
            return is_string($json) && $json !== '' && ! str_starts_with($json, '{') ? $json : '';
        }

        return collect($ratio)->map(fn ($n, $size) => $size . ':' . $n)->implode(', ');
    }

    /* ------------------------------------------------------------------ */
    /*  Totals                                                              */
    /* ------------------------------------------------------------------ */

    public static function shipmentTotals(int $shipmentId): object
    {
        $r = DB::table('shipment_lines')->where('shipment_id', $shipmentId)
            ->selectRaw('count(*) as n, coalesce(sum(qty),0) as qty, coalesce(sum(cartons),0) as cartons, coalesce(sum(fob_value),0) as fob')->first();

        return (object) ['lines' => (int) $r->n, 'qty' => (float) $r->qty, 'cartons' => (int) $r->cartons, 'fob' => round((float) $r->fob, 4)];
    }

    /** Puts an invoice's total and BDT total back in step with its lines. */
    public static function refreshCi(?int $ciId): void
    {
        if (! $ciId) {
            return;
        }
        $total = round((float) DB::table('ci_lines')->where('commercial_invoice_id', $ciId)->sum('amount'), 4);
        $rate = (float) (DB::table('commercial_invoices')->where('id', $ciId)->value('exchange_rate') ?: 1);
        DB::table('commercial_invoices')->where('id', $ciId)->update(['total' => $total, 'base_total' => round($total * $rate, 2)]);
    }

    /** Puts a packing list's carton count, weights and volume back in step with its cartons. */
    public static function refreshPackingList(?int $plId): void
    {
        if (! $plId) {
            return;
        }
        $cartons = DB::table('cartons')->where('packing_list_id', $plId)->get();
        $count = 0;
        $net = $gross = $cbm = 0.0;
        foreach ($cartons as $c) {
            $n = max(0, (int) $c->carton_to - (int) $c->carton_from + 1);
            $count += $n;
            $net += $n * (float) $c->net_kg;
            $gross += $n * (float) $c->gross_kg;
            $cbm += $n * (self::cbmPerCarton($c->dims) ?? 0);
        }
        DB::table('packing_lists')->where('id', $plId)->update([
            'total_cartons' => $count, 'net_kg' => round($net, 3), 'gross_kg' => round($gross, 3), 'cbm' => round($cbm, 3),
        ]);
    }

    /** The day the EXP clock starts: the B/L date, else the ETD, else the ex-factory date. */
    public static function shippedOn(?object $shipment): ?Carbon
    {
        $d = $shipment ? ($shipment->bl_date ?? $shipment->etd ?? $shipment->ex_factory_on) : null;

        return $d ? Carbon::parse($d)->startOfDay() : null;
    }

    /** EXP due dates for a shipment: [hand to bank by, money home by]. */
    public static function expDueDates(?int $shipmentId): array
    {
        $s = $shipmentId ? DB::table('shipments')->where('id', $shipmentId)->first() : null;
        $on = self::shippedOn($s);

        return $on ? [$on->copy()->addDays(self::expSubmitDays())->toDateString(), $on->copy()->addMonthsNoOverflow(self::realizationMonths())->toDateString()] : [null, null];
    }

    /** Brings the due dates of a shipment's EXP forms up to date (after shipping, or a B/L date change). */
    public static function refreshExpDates(int $shipmentId): void
    {
        [$submit, $repatriate] = self::expDueDates($shipmentId);
        DB::table('exp_forms')->where('shipment_id', $shipmentId)->whereNull('deleted_at')
            ->update(['submit_due_on' => $submit, 'repatriation_due_on' => $repatriate]);
    }

    /** Export money received against an invoice so far (realizations, in the invoice currency). */
    public static function realized(?int $ciId): float
    {
        return $ciId ? round((float) DB::table('realizations')->whereNull('deleted_at')->where('commercial_invoice_id', $ciId)->sum('realized_amount'), 4) : 0.0;
    }

    /**
     * Where an EXP form stands, for badges and the export desk:
     * [key, label, colour, days] where days is to the next due date (negative when past).
     */
    public static function expState(object $exp): array
    {
        $today = now()->startOfDay();
        if (! $exp->submitted_on) {
            if (! $exp->submit_due_on) {
                return ['waiting', __('Waiting for shipment'), 'secondary', null];
            }
            $days = (int) $today->diffInDays(Carbon::parse($exp->submit_due_on), false);
            if ($days < 0) {
                return ['overdue', __('Bank submission overdue by :d days', ['d' => -$days]), 'danger', $days];
            }

            return $days <= self::warnDays()
                ? ['due_soon', $days === 0 ? __('Submit to bank today') : __('Submit to bank within :d days', ['d' => $days]), 'warning', $days]
                : ['open', __('Submit to bank by :date', ['date' => Carbon::parse($exp->submit_due_on)->format('d M Y')]), 'info', $days];
        }

        $value = (float) $exp->value;
        $realized = self::realized($exp->commercial_invoice_id);
        // A shortfall the buyer will not pay (a claim, a discount) is written off on the realization and closes the EXP too.
        $short = $exp->commercial_invoice_id ? (float) DB::table('realizations')->whereNull('deleted_at')
            ->where('commercial_invoice_id', $exp->commercial_invoice_id)->sum('short_amount') : 0.0;
        if ($value > 0 && $realized + $short + 0.005 >= $value) {
            return $short > 0.005
                ? ['realized', __('Money received, :s short', ['s' => self::money($short)]), 'success', null]
                : ['realized', __('Money received'), 'success', null];
        }
        if ($exp->repatriation_due_on) {
            $days = (int) $today->diffInDays(Carbon::parse($exp->repatriation_due_on), false);
            if ($days < 0) {
                return ['repatriation_overdue', __('Export money overdue by :d days', ['d' => -$days]), 'danger', $days];
            }
            if ($days <= 30) {
                return ['repatriation_due', __('Export money due within :d days', ['d' => $days]), 'warning', $days];
            }
        }

        return ['submitted', __('With the bank, waiting for the money'), 'primary', null];
    }

    /** The checklist a shipment needs, from its payment term and incoterm. */
    public static function standardDocs(object $shipment): array
    {
        $docs = ['commercial_invoice', 'packing_list', 'bill_of_lading', 'certificate_of_origin', 'exp_form', 'bill_of_export'];
        $orderIds = DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
            ->where('l.shipment_id', $shipment->id)->distinct()->pluck('d.order_id');
        $termTypes = DB::table('orders as o')->join('payment_terms as t', 't.id', '=', 'o.payment_term_id')->whereIn('o.id', $orderIds)->pluck('t.type');
        if ($termTypes->contains(fn ($t) => str_starts_with((string) $t, 'lc'))) {
            array_push($docs, 'bill_of_exchange', 'beneficiary_certificate');
        }
        $incoterm = $shipment->incoterm_id ? DB::table('incoterms')->where('id', $shipment->incoterm_id)->value('code') : null;
        if (in_array($incoterm, ['CIF', 'CIP'], true)) {
            $docs[] = 'insurance';
        }
        if (DB::table('inspections')->whereIn('order_id', $orderIds)->where('type', 'final')->whereNull('deleted_at')->exists()) {
            $docs[] = 'inspection_certificate';
        }

        return $docs;
    }

    /** Whether the system already holds a document of this type for the shipment. */
    public static function docInSystem(object $shipment, string $type): bool
    {
        $id = $shipment->id;

        return match ($type) {
            'commercial_invoice' => DB::table('commercial_invoices')->whereNull('deleted_at')->where('shipment_id', $id)->where('stage', 'final')->exists(),
            'packing_list' => DB::table('packing_lists as p')->join('cartons as c', 'c.packing_list_id', '=', 'p.id')->whereNull('p.deleted_at')->where('p.shipment_id', $id)->exists(),
            'bill_of_lading' => (bool) $shipment->bl_no && (bool) $shipment->bl_date,
            'certificate_of_origin' => DB::table('coo_records')->whereNull('deleted_at')->where('shipment_id', $id)->exists(),
            'exp_form' => DB::table('exp_forms')->whereNull('deleted_at')->where('shipment_id', $id)->exists(),
            'bill_of_export' => DB::table('export_declarations')->whereNull('deleted_at')->where('shipment_id', $id)->exists(),
            default => false,
        };
    }

    /* ------------------------------------------------------------------ */
    /*  Steps                                                               */
    /* ------------------------------------------------------------------ */

    protected static function fail(string $message): never
    {
        throw ValidationException::withMessages(['stage' => $message]);
    }

    /** Draft to shipped: needs lines and the B/L (or AWB) number and date; the EXP clock starts. */
    public static function ship(int $id): void
    {
        DB::transaction(function () use ($id) {
            $s = DB::table('shipments')->where('id', $id)->lockForUpdate()->first();
            if (! $s || $s->deleted_at || ($s->stage ?: 'draft') !== 'draft') {
                self::fail(__('Only a draft shipment can be marked shipped.'));
            }
            if (! DB::table('shipment_lines')->where('shipment_id', $id)->exists()) {
                self::fail(__('Add the order lines this shipment carries first.'));
            }
            if (! $s->bl_no || ! $s->bl_date) {
                self::fail(__('Type the B/L or AWB number and date on the shipment first: the EXP deadline counts from that date.'));
            }
            if (Carbon::parse($s->bl_date)->isFuture()) {
                self::fail(__('The B/L date is in the future. Mark the shipment shipped once the goods are on board.'));
            }
            // A line may have been pushed past its order by another shipment since it was added.
            foreach (DB::table('shipment_lines')->where('shipment_id', $id)->get() as $l) {
                [$limit] = Sourcing::lineLimit((int) $l->order_detail_id);
                if (self::shippedQty((int) $l->order_detail_id) > $limit + 0.0005) {
                    self::fail(__('Order line :line is now over its order quantity across shipments. Correct the quantities first.', ['line' => Sourcing::lineLabel($l->order_detail_id)]));
                }
            }
            DB::table('shipments')->where('id', $id)->update(['stage' => 'shipped', 'shipped_by' => auth('admin')->id(), 'shipped_at' => now(), 'updated_at' => now()]);
            self::refreshExpDates($id);
        });
    }

    /** A shipment that will not go: allowed while no invoice is final and no EXP or bill of export is made. */
    public static function cancel(int $id, string $reason): void
    {
        DB::transaction(function () use ($id, $reason) {
            $s = DB::table('shipments')->where('id', $id)->lockForUpdate()->first();
            if (! $s || $s->deleted_at || ($s->stage ?: 'draft') === 'cancelled') {
                self::fail(__('This shipment is already cancelled.'));
            }
            if (DB::table('commercial_invoices')->whereNull('deleted_at')->where('shipment_id', $id)->where('stage', 'final')->exists()) {
                self::fail(__('A final commercial invoice is made for this shipment. It cannot be cancelled.'));
            }
            if (DB::table('exp_forms')->whereNull('deleted_at')->where('shipment_id', $id)->exists()
                || DB::table('export_declarations')->whereNull('deleted_at')->where('shipment_id', $id)->exists()) {
                self::fail(__('An EXP form or bill of export is recorded for this shipment. It cannot be cancelled.'));
            }
            DB::table('shipments')->where('id', $id)->update(['stage' => 'cancelled', 'cancel_reason' => $reason, 'updated_at' => now()]);
        });
    }

    /** Draft to final: needs lines and a total; after this the invoice is fixed and can take an EXP. */
    public static function finalizeCi(int $id): void
    {
        DB::transaction(function () use ($id) {
            $ci = DB::table('commercial_invoices')->where('id', $id)->lockForUpdate()->first();
            if (! $ci || $ci->deleted_at || ($ci->stage ?: 'draft') !== 'draft') {
                self::fail(__('Only a draft invoice can be made final.'));
            }
            if (! DB::table('ci_lines')->where('commercial_invoice_id', $id)->exists()) {
                self::fail(__('Add the invoice lines first.'));
            }
            self::refreshCi($id);
            if ((float) DB::table('commercial_invoices')->where('id', $id)->value('total') <= 0) {
                self::fail(__('The invoice total is zero. Check the unit prices.'));
            }
            if (DB::table('shipments')->where('id', $ci->shipment_id)->value('stage') === 'cancelled') {
                self::fail(__('The shipment is cancelled.'));
            }
            // Through the model, not DB::table(): saving a final invoice is what posts its export-bill journal (erp.ci).
            \App\Models\Commercial\CommercialInvoice::findOrFail($id)
                ->update(['stage' => 'final', 'finalized_by' => auth('admin')->id(), 'finalized_at' => now()]);
        });
    }

    /** Adds the standard documents to a shipment's checklist; returns how many were added. */
    public static function fillChecklist(int $id): int
    {
        return DB::transaction(function () use ($id) {
            $s = DB::table('shipments')->where('id', $id)->first();
            if (! $s || $s->deleted_at || $s->stage === 'cancelled') {
                self::fail(__('The shipment is cancelled.'));
            }
            $have = DB::table('doc_checklists')->where('shipment_id', $id)->pluck('doc_type')->all();
            $n = 0;
            foreach (self::standardDocs($s) as $type) {
                if (in_array($type, $have, true)) {
                    continue;
                }
                DB::table('doc_checklists')->insert([
                    'shipment_id' => $id, 'doc_type' => $type, 'required' => 1, 'status' => 'Active',
                    'entry_id' => auth('admin')->id(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $n++;
            }

            return $n;
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Labels                                                              */
    /* ------------------------------------------------------------------ */

    public static function stageBadge(?string $stage): string
    {
        $stage = $stage ?: 'draft';
        $label = self::SHIPMENT_STAGES[$stage] ?? self::CI_STAGES[$stage] ?? $stage;

        return '<span class="badge bg-' . (self::STAGE_COLORS[$stage] ?? 'secondary') . '">' . e(__($label)) . '</span>';
    }

    public static function money($v, int $dp = 2): string
    {
        return number_format((float) $v, $dp);
    }

    public static function qty($v): string
    {
        return Inventory::qty($v);
    }

    public static function currencyCode($id): string
    {
        return $id ? (string) DB::table('currencies')->where('id', $id)->value('code') : '';
    }
}
