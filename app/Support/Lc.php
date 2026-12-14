<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * LC & banking (design 7.11, Decisions Master D08), set to UCP 600 and Bangladesh Bank practice.
 *
 * Two kinds of export LC: the company's own (it is the beneficiary; its bank, its books) and a
 * factory's LC kept for tracking only (the factory is the beneficiary; nothing goes to the books).
 * A back-to-back LC against the company's own LC and packing credit need the company to be a bonded
 * exporter (setting lc.bonded_exporter); a factory's BTB LC can always be tracked.
 */
class Lc
{
    public const KINDS = [
        'export' => 'Export LC from the buyer',
        'transferable' => 'Transferable export LC',
        'transferred' => 'Transferred to the factory',
    ];

    public const TYPES = [
        'sight' => 'At sight',
        'usance' => 'Usance (acceptance)',
        'deferred' => 'Deferred payment',
        'upas' => 'UPAS (usance payable at sight)',
    ];

    public const FACILITY_TYPES = [
        'pc' => 'Packing credit (PC)',
        'edf' => 'Export Development Fund (EDF)',
        'btb' => 'Back-to-back LC limit',
        'fbp' => 'Foreign bill purchase (FBP)',
        'od' => 'Overdraft (OD)',
        'cc' => 'Cash credit (CC)',
        'ltr' => 'Loan against trust receipt (LTR)',
    ];

    /** Facilities a packing credit / export loan can be drawn from. */
    public const LOAN_FACILITIES = ['pc', 'edf'];

    public const DISCREPANCY_KINDS = [
        'late_shipment' => 'Late shipment',
        'late_presentation' => 'Late presentation',
        'expired' => 'Presented after the LC expired',
        'overdrawn' => 'Amount over the LC',
        'other' => 'Other',
    ];

    public const STATE_COLORS = [
        'expired' => 'danger', 'expiring' => 'warning', 'open' => 'success', 'drawn' => 'secondary',
        'paid' => 'success', 'due' => 'warning', 'overdue' => 'danger', 'accepted' => 'info', 'waiting' => 'secondary',
    ];

    /* ------------------------------------------------------------------ */
    /*  Settings                                                            */
    /* ------------------------------------------------------------------ */

    public static function setting(string $key, $default)
    {
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');

        return $v === null || $v === '' ? $default : $v;
    }

    public static function bondedExporter(): bool
    {
        return (bool) (int) self::setting('lc.bonded_exporter', 0);
    }

    public static function btbMaxPct(): float
    {
        $v = (float) self::setting('lc.btb_max_pct', 75);

        return $v > 0 && $v <= 100 ? $v : 75.0;
    }

    public static function btbMaxUsance(): int
    {
        $v = (int) self::setting('lc.btb_max_usance_days', 270);

        return $v > 0 ? $v : 270;
    }

    public static function presentationDays(): int
    {
        $v = (int) self::setting('lc.presentation_days', 21);

        return $v > 0 ? $v : 21;
    }

    public static function warnDays(): int
    {
        $v = (int) self::setting('lc.warn_days', 15);

        return $v > 0 ? $v : 15;
    }

    public static function kindOptions(): array
    {
        return array_map(fn ($l) => __($l), self::KINDS);
    }

    public static function typeOptions(): array
    {
        return array_map(fn ($l) => __($l), self::TYPES);
    }

    public static function facilityOptions(): array
    {
        return array_map(fn ($l) => __($l), self::FACILITY_TYPES);
    }

    public static function discrepancyOptions(): array
    {
        return array_map(fn ($l) => __($l), self::DISCREPANCY_KINDS);
    }

    public static function label(array $list, ?string $code): string
    {
        return $code ? __($list[$code] ?? $code) : '';
    }

    /* ------------------------------------------------------------------ */
    /*  The LC as it stands                                                 */
    /* ------------------------------------------------------------------ */

    public static function lc($id): ?object
    {
        return is_numeric($id) ? DB::table('lcs')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    /** True when an LC's type pays later and needs a number of days. */
    /** Whether a BTB LC or loan on this LC or sales contract is the company's own (a sales contract always is). */
    public static function ownBase($lcId, $contractId): bool
    {
        if (is_numeric($lcId)) {
            return (bool) (self::lc($lcId)?->is_own);
        }

        return is_numeric($contractId);
    }

    public static function isUsance(?string $type): bool
    {
        return in_array($type, ['usance', 'deferred', 'upas'], true);
    }

    /**
     * Amount, expiry and last shipment date after the amendments the beneficiary accepted
     * (UCP 600 art. 10: an amendment binds only once accepted).
     */
    public static function terms(object $lc, ?int $exceptAmendment = null): array
    {
        $t = ['amount' => (float) $lc->amount, 'expires_on' => $lc->expires_on, 'last_ship_on' => $lc->last_ship_on, 'amend_no' => 0];
        $rows = DB::table('lc_amendments')->where('lc_id', $lc->id)->whereNotNull('accepted_on')
            ->when($exceptAmendment, fn ($q) => $q->where('id', '!=', $exceptAmendment))->orderBy('amend_no')->get();
        foreach ($rows as $a) {
            if ((float) $a->new_amount > 0) {
                $t['amount'] = (float) $a->new_amount;
            }
            $t['expires_on'] = $a->new_expires_on ?: $t['expires_on'];
            $t['last_ship_on'] = $a->new_last_ship_on ?: $t['last_ship_on'];
            $t['amend_no'] = (int) $a->amend_no;
        }

        return $t;
    }

    /** The most the LC can be drawn for: amount plus its tolerance (UCP 600 art. 30). */
    public static function limit(object $lc, ?float $amount = null): float
    {
        return round(($amount ?? self::terms($lc)['amount']) * (1 + (float) $lc->tolerance_pct / 100), 4);
    }

    /** Net FOB: the LC value less freight, insurance and commission (Bangladesh Bank). */
    public static function netFob(object $lc, ?float $amount = null): float
    {
        $amount = $amount ?? self::terms($lc)['amount'];

        return max(0, round($amount - (float) $lc->freight_amount - (float) $lc->insurance_amount - (float) $lc->commission_amount, 4));
    }

    /** What back-to-back LCs may come to against this LC, in BDT. */
    public static function btbEntitlement(object $lc, ?float $amount = null): float
    {
        return round(self::netFob($lc, $amount) * self::btbMaxPct() / 100 * (float) $lc->exchange_rate, 2);
    }

    /** BTB LCs opened against an LC (or a sales contract), in BDT. */
    public static function btbUsed(?int $lcId, ?int $contractId = null, ?int $except = null): float
    {
        return round((float) DB::table('btb_lcs')->whereNull('deleted_at')
            ->when($lcId, fn ($q) => $q->where('master_lc_id', $lcId), fn ($q) => $q->where('sales_contract_id', $contractId))
            ->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('base_amount'), 2);
    }

    public static function ordersOnLc(int $lcId, ?int $except = null): float
    {
        return round((float) DB::table('lc_orders')->where('lc_id', $lcId)->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('value'), 4);
    }

    /** What has been drawn: documents handed to the bank under the LC. */
    public static function drawn(int $lcId, ?int $except = null): float
    {
        return round((float) DB::table('lc_document_submissions')->whereNull('deleted_at')->where('lc_id', $lcId)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 4);
    }

    /** Export loans against an LC, in BDT. */
    public static function loansOnLc(int $lcId, ?int $except = null): float
    {
        return round((float) DB::table('export_loans')->whereNull('deleted_at')->where('lc_id', $lcId)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('base_amount'), 2);
    }

    /** [state, label, detail] of an LC. */
    public static function state(object $lc): array
    {
        $t = self::terms($lc);
        $today = now()->startOfDay();
        $exp = $t['expires_on'] ? Carbon::parse($t['expires_on'])->startOfDay() : null;
        $drawn = self::drawn((int) $lc->id);
        if ($drawn > 0 && $drawn + 0.005 >= $t['amount']) {
            return ['drawn', __('Fully drawn'), __(':v drawn', ['v' => Export::money($drawn)])];
        }
        if ($exp && $exp->lt($today)) {
            return ['expired', __('Expired'), $exp->format('d M Y')];
        }
        if ($exp && $today->diffInDays($exp) <= self::warnDays()) {
            return ['expiring', __('Expires soon'), __(':n days left', ['n' => (int) $today->diffInDays($exp)])];
        }

        return ['open', __('Open'), $exp ? __('Until :d', ['d' => $exp->format('d M Y')]) : ''];
    }

    /* ------------------------------------------------------------------ */
    /*  Back-to-back LCs and loans                                          */
    /* ------------------------------------------------------------------ */

    public static function btbAccepted(int $btbId, ?int $except = null): float
    {
        return round((float) DB::table('btb_acceptances')->where('btb_lc_id', $btbId)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 4);
    }

    public static function btbPaid(int $btbId): float
    {
        return round((float) DB::table('btb_acceptances')->where('btb_lc_id', $btbId)->whereNotNull('paid_on')->sum('amount'), 4);
    }

    /** [state, label, detail] of a bill that falls due on a date: paid, overdue, due soon or waiting. */
    public static function dueState($maturity, $paidOn = null): array
    {
        if ($paidOn) {
            return ['paid', __('Paid'), Carbon::parse($paidOn)->format('d M Y')];
        }
        if (! $maturity) {
            return ['waiting', __('No due date'), ''];
        }
        $d = Carbon::parse($maturity)->startOfDay();
        $today = now()->startOfDay();
        if ($d->lt($today)) {
            return ['overdue', __('Overdue'), __(':n days', ['n' => (int) $d->diffInDays($today)])];
        }
        if ($today->diffInDays($d) <= self::warnDays()) {
            return ['due', __('Due soon'), $d->format('d M Y')];
        }

        return ['accepted', __('Due :d', ['d' => $d->format('d M Y')]), ''];
    }

    /** Outstanding on a facility's loans in BDT: amount less what has been adjusted. */
    public static function facilityUsed(int $facilityId, ?int $except = null): float
    {
        return round((float) DB::table('export_loans')->whereNull('deleted_at')->where('bank_facility_id', $facilityId)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->sum(DB::raw('(amount - adjusted_amount) * exchange_rate')), 2);
    }

    /** A date plus banking days; Friday and Saturday are not banking days in Bangladesh. */
    public static function addBankingDays($date, int $days): Carbon
    {
        $d = Carbon::parse($date)->startOfDay();
        while ($days > 0) {
            $d->addDay();
            if (! in_array($d->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY], true)) {
                $days--;
            }
        }

        return $d;
    }

    public static function badge(string $state, string $label): string
    {
        return '<span class="badge bg-' . (self::STATE_COLORS[$state] ?? 'secondary') . '">' . e($label) . '</span>';
    }

    /* ------------------------------------------------------------------ */
    /*  Documents handed to the bank                                        */
    /* ------------------------------------------------------------------ */

    /**
     * Discrepancies the system can see on a presentation (UCP 600 art. 14 c, 30, 31):
     * shipped after the last shipment date, presented late or after expiry, or more than the LC allows.
     *
     * @return array<string, string> kind => description
     */
    public static function findDiscrepancies(object $sub): array
    {
        $lc = self::lc($sub->lc_id);
        if (! $lc || ! $sub->submitted_on) {
            return [];
        }
        $t = self::terms($lc);
        $out = [];
        $blDate = DB::table('commercial_invoices as c')->join('shipments as s', 's.id', '=', 'c.shipment_id')
            ->where('c.id', $sub->commercial_invoice_id)->value('s.bl_date');
        $submitted = Carbon::parse($sub->submitted_on)->startOfDay();
        if ($blDate && $t['last_ship_on'] && $blDate > substr((string) $t['last_ship_on'], 0, 10)) {
            $out['late_shipment'] = __('Shipped on :b, after the last shipment date :l.', ['b' => Carbon::parse($blDate)->format('d M Y'), 'l' => Carbon::parse($t['last_ship_on'])->format('d M Y')]);
        }
        $days = (int) ($lc->presentation_days ?: self::presentationDays());
        if ($blDate && Carbon::parse($blDate)->startOfDay()->addDays($days)->lt($submitted)) {
            $out['late_presentation'] = __('Presented :n days after shipment; the LC allows :d.', ['n' => (int) Carbon::parse($blDate)->startOfDay()->diffInDays($submitted), 'd' => $days]);
        }
        if ($t['expires_on'] && Carbon::parse($t['expires_on'])->startOfDay()->lt($submitted)) {
            $out['expired'] = __('The LC expired on :d.', ['d' => Carbon::parse($t['expires_on'])->format('d M Y')]);
        }
        $limit = self::limit($lc, $t['amount']);
        $drawn = self::drawn((int) $lc->id, (int) $sub->id) + (float) $sub->amount;
        if ($drawn > $limit + 0.005) {
            $out['overdrawn'] = __('Drawings come to :d, over the LC limit of :l.', ['d' => Export::money($drawn), 'l' => Export::money($limit)]);
        }

        return $out;
    }
}
