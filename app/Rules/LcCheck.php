<?php

namespace App\Rules;

use App\Support\Export;
use App\Support\Lc;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Checks of the LC & banking forms that read more than one field or other rows
 * (UCP 600, Bangladesh Bank foreign exchange rules, Decisions Master D08).
 *
 * new LcCheck('what', $this->all(), $id): $in is the form, $id the row being edited (or null).
 */
class LcCheck implements ValidationRule
{
    private ?int $id;

    public function __construct(private string $check, private array $in = [], $id = null)
    {
        $this->id = is_object($id) ? (int) $id->getKey() : (is_numeric($id) ? (int) $id : null);
    }

    private function in(string $key)
    {
        $v = $this->in[$key] ?? null;

        return $v === '' ? null : $v;
    }

    private static function d($date): ?string
    {
        try {
            return $date ? Carbon::parse($date)->toDateString() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function show($date): string
    {
        return Carbon::parse($date)->format('d M Y');
    }

    /** The LC (or sales contract) a back-to-back LC or a loan stands on, and whether it is the company's own. */
    private function base(): array
    {
        if (is_numeric($this->in('master_lc_id') ?? $this->in('lc_id'))) {
            $lc = Lc::lc($this->in('master_lc_id') ?? $this->in('lc_id'));

            return [$lc, $lc ? (bool) $lc->is_own : null, $lc?->issued_on];
        }
        if (is_numeric($this->in('sales_contract_id'))) {
            $c = DB::table('sales_contracts')->whereNull('deleted_at')->where('id', $this->in('sales_contract_id'))->first();

            return [null, $c ? true : null, $c?->contract_on];
        }

        return [null, null, null];
    }

    /**
     * True when this is an edit of a saved row whose given columns are unchanged. Turning the bonded exporter
     * setting off stops new BTB LCs and loans; the ones already recorded stay editable (remarks, dates, bills).
     */
    private function sameRow(string $table, array $cols): bool
    {
        if (! $this->id) {
            return false;
        }
        $row = DB::table($table)->where('id', $this->id)->first();
        if (! $row) {
            return false;
        }
        foreach ($cols as $c) {
            if (array_key_exists($c, $this->in) && (string) ($row->{$c} ?? '') !== (string) ($this->in[$c] ?? '')) {
                return false;
            }
        }

        return true;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $method = 'check' . str_replace('_', '', ucwords($this->check, '_'));
        $this->{$method}($value, $fail);
    }

    /* ---------------- Export LC ---------------- */

    /** A transferred LC is the factory's: it is tracked, never in our books. */
    private function checkLcKind($value, Closure $fail): void
    {
        if ($value === 'transferred' && filter_var($this->in('is_own'), FILTER_VALIDATE_BOOLEAN)) {
            $fail(__('An LC transferred to the factory is the factory\'s LC. Untick "Own LC" for it.'));
        }
    }

    /** Own or tracking stays as it is once BTB LCs, documents or loans stand on the LC. */
    private function checkLcOwn($value, Closure $fail): void
    {
        if (! $this->id) {
            return;
        }
        $saved = (bool) DB::table('lcs')->where('id', $this->id)->value('is_own');
        if ($saved === filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
            return;
        }
        foreach (['btb_lcs' => 'master_lc_id', 'lc_document_submissions' => 'lc_id', 'export_loans' => 'lc_id'] as $t => $k) {
            if (DB::table($t)->whereNull('deleted_at')->where($k, $this->id)->exists()) {
                $fail(__('Back-to-back LCs, bank documents or loans stand on this LC, so whether it is our own stays as it is.'));

                return;
            }
        }
    }

    /** Freight, insurance and commission are parts of the LC value, so together they stay below it. */
    private function checkLcCosts($value, Closure $fail): void
    {
        $amount = (float) $this->in('amount');
        $parts = (float) $this->in('freight_amount') + (float) $this->in('insurance_amount') + (float) $this->in('commission_amount');
        if ($amount > 0 && $parts >= $amount) {
            $fail(__('Freight, insurance and commission come to :p, which is not less than the LC amount :a.', ['p' => Export::money($parts), 'a' => Export::money($amount)]));
        }
    }

    /** The LC amount (on edit, before amendments) still covers the orders and the drawings on it. */
    private function checkLcAmount($value, Closure $fail): void
    {
        if (! $this->id || ! is_numeric($value)) {
            return;
        }
        $lc = Lc::lc($this->id);
        if (! $lc || DB::table('lc_amendments')->where('lc_id', $this->id)->exists()) {
            return;
        }
        $limit = (float) $value * (1 + (float) $this->in('tolerance_pct') / 100);
        $orders = Lc::ordersOnLc($this->id);
        if ($orders > $limit + 0.005) {
            $fail(__('Orders worth :o are on this LC, more than this amount with its tolerance allows.', ['o' => Export::money($orders)]));
        }
    }

    /** A usance LC names its days; an LC at sight has none. */
    private function checkLcUsance($value, Closure $fail): void
    {
        if (filled($value) && ! Lc::isUsance($this->in('lc_type'))) {
            $fail(__('An LC at sight is paid on presentation, so it has no usance days. Leave this blank.'));
        }
    }

    /* ---------------- Amendments ---------------- */

    private function amendmentLc(): ?object
    {
        return Lc::lc($this->in('lc_id'));
    }

    private function checkAmendDate($value, Closure $fail): void
    {
        $lc = $this->amendmentLc();
        if ($lc && ($d = self::d($value)) && $lc->issued_on && $d < self::d($lc->issued_on)) {
            $fail(__('The LC was issued on :d; an amendment comes after it.', ['d' => self::show($lc->issued_on)]));
        }
    }

    /** A new amount still covers the orders on the LC, what has been drawn, and the BTB LCs opened against it. */
    private function checkAmendAmount($value, Closure $fail): void
    {
        $lc = $this->amendmentLc();
        if (! $lc || ! is_numeric($value) || (float) $value <= 0) {
            return;
        }
        $new = (float) $value;
        $limit = Lc::limit($lc, $new);
        $orders = Lc::ordersOnLc((int) $lc->id);
        $drawn = Lc::drawn((int) $lc->id);
        if ($orders > $limit + 0.005) {
            $fail(__('Orders worth :o are on this LC, more than the new amount with its tolerance allows.', ['o' => Export::money($orders)]));
        } elseif ($drawn > $limit + 0.005) {
            $fail(__(':d has already been drawn under this LC, more than the new amount allows.', ['d' => Export::money($drawn)]));
        } elseif (($used = Lc::btbUsed((int) $lc->id)) > Lc::btbEntitlement($lc, $new) + 0.005) {
            $fail(__('BTB LCs worth BDT :u are open against this LC; at the new amount BTB LCs may come to BDT :e only.', ['u' => Export::money($used), 'e' => Export::money(Lc::btbEntitlement($lc, $new))]));
        }
    }

    /** The new last shipment date is not after the expiry (the new one, or the LC's own). */
    private function checkAmendShip($value, Closure $fail): void
    {
        $lc = $this->amendmentLc();
        if (! $lc || ! ($d = self::d($value))) {
            return;
        }
        $exp = self::d($this->in('new_expires_on')) ?? self::d(Lc::terms($lc, $this->id)['expires_on']);
        if ($exp && $d > $exp) {
            $fail(__('The last shipment date comes on or before the expiry date (:d).', ['d' => self::show($exp)]));
        }
    }

    /** The new expiry is not before the last shipment date (the new one, or the LC's own). */
    private function checkAmendExpiry($value, Closure $fail): void
    {
        $lc = $this->amendmentLc();
        if (! $lc || ! ($d = self::d($value)) || filled($this->in('new_last_ship_on'))) {
            return;
        }
        $ship = self::d(Lc::terms($lc, $this->id)['last_ship_on']);
        if ($ship && $d < $ship) {
            $fail(__('The LC\'s last shipment date is :d; the expiry comes on or after it.', ['d' => self::show($ship)]));
        }
    }

    /* ---------------- Back-to-back LCs ---------------- */

    /**
     * Bangladesh Bank: only a bonded export-oriented unit opens back-to-back LCs. On our own LC or sales contract
     * that needs the bonded setting (D08); against a factory's LC the BTB is the factory's, recorded for tracking.
     */
    private function checkBtbBase($value, Closure $fail): void
    {
        [$lc, $own] = $this->base();
        if ($this->sameRow('btb_lcs', ['master_lc_id', 'sales_contract_id'])) {
            return; // an existing BTB LC on the same LC or contract keeps its place; the setting governs new ones
        }
        if ($own === true && ! Lc::bondedExporter()) {
            $fail(__('The company is not set up as a bonded exporter, so it cannot open a back-to-back LC on its own LC or contract. Record the factory\'s BTB LC against the factory\'s LC instead, or turn on "Bonded exporter" in LC Desk settings once the licence and bank limit are in place.'));
        } elseif ($lc && Lc::state($lc)[0] === 'expired') {
            $fail(__('This LC has expired.'));
        }
    }

    private function checkBtbIssued($value, Closure $fail): void
    {
        [, , $from] = $this->base();
        if ($from && ($d = self::d($value)) && $d < self::d($from)) {
            $fail(__('The master LC or contract is dated :d; a back-to-back LC comes after it.', ['d' => self::show($from)]));
        }
    }

    private function checkBtbUsance($value, Closure $fail): void
    {
        if (is_numeric($value) && (int) $value > Lc::btbMaxUsance()) {
            $fail(__('Bangladesh Bank allows a back-to-back LC usance of up to :n days.', ['n' => Lc::btbMaxUsance()]));
        }
    }

    /** Accepted bills stay within the BTB LC amount; the amount cannot go below what was accepted. */
    private function checkBtbAmount($value, Closure $fail): void
    {
        if ($this->id && is_numeric($value) && ($acc = Lc::btbAccepted($this->id)) > (float) $value + 0.005) {
            $fail(__('Bills worth :a are accepted under this BTB LC already.', ['a' => Export::money($acc)]));
        }
    }

    /* ---------------- BTB acceptances ---------------- */

    private function btb(): ?object
    {
        return is_numeric($this->in('btb_lc_id')) ? DB::table('btb_lcs')->whereNull('deleted_at')->where('id', $this->in('btb_lc_id'))->first() : null;
    }

    private function checkAccDocs($value, Closure $fail): void
    {
        $b = $this->btb();
        if ($b && $b->issued_on && ($d = self::d($value)) && $d < self::d($b->issued_on)) {
            $fail(__('The BTB LC was opened on :d; the supplier\'s documents come after it.', ['d' => self::show($b->issued_on)]));
        }
    }

    private function checkAccAmount($value, Closure $fail): void
    {
        $b = $this->btb();
        if (! $b || ! is_numeric($value)) {
            return;
        }
        $done = Lc::btbAccepted((int) $b->id, $this->id);
        if ($done + (float) $value > (float) $b->amount + 0.005) {
            $fail(__('This BTB LC is for :a; :d is accepted already, so :l is left.', ['a' => Export::money($b->amount), 'd' => Export::money($done), 'l' => Export::money(max(0, (float) $b->amount - $done))]));
        }
    }

    /** A maturity date or a payment comes only after the bank accepted the bill. */
    private function checkNeedsAccepted($value, Closure $fail): void
    {
        if (filled($value) && blank($this->in('accepted_on'))) {
            $fail(__('Give the acceptance date first.'));
        }
    }

    /* ---------------- Documents handed to the bank ---------------- */

    /** Documents go to the bank after the goods are shipped (the bill of lading date). */
    private function checkSubDate($value, Closure $fail): void
    {
        if (! ($d = self::d($value)) || ! is_numeric($this->in('commercial_invoice_id'))) {
            return;
        }
        $bl = DB::table('commercial_invoices as c')->join('shipments as s', 's.id', '=', 'c.shipment_id')
            ->where('c.id', $this->in('commercial_invoice_id'))->value('s.bl_date');
        if ($bl && $d < self::d($bl)) {
            $fail(__('The goods were shipped on :d; the documents go to the bank after that.', ['d' => self::show($bl)]));
        }
    }

    private function checkSubAmount($value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->in('commercial_invoice_id'))) {
            return;
        }
        $ci = DB::table('commercial_invoices')->where('id', $this->in('commercial_invoice_id'))->first(['total', 'currency_id']);
        if ($ci && (float) $value > (float) $ci->total + 0.005) {
            $fail(__('The invoice is for :c :t; the bill cannot be for more.', ['c' => Export::currencyCode($ci->currency_id), 't' => Export::money($ci->total)]));
        }
    }

    /* ---------------- Discrepancies ---------------- */

    private function checkResolved($value, Closure $fail): void
    {
        $sub = is_numeric($this->in('lc_document_submission_id'))
            ? DB::table('lc_document_submissions')->where('id', $this->in('lc_document_submission_id'))->value('submitted_on') : null;
        if ($sub && ($d = self::d($value)) && $d < self::d($sub)) {
            $fail(__('The documents went to the bank on :d; a discrepancy is settled after that.', ['d' => self::show($sub)]));
        }
    }

    /** Only the system writes the discrepancies it finds; a person records the others. */
    private function checkDiscKind($value, Closure $fail): void
    {
        if (! $this->id && $value !== 'other' && is_numeric($this->in('lc_document_submission_id'))
            && DB::table('discrepancies')->where('lc_document_submission_id', $this->in('lc_document_submission_id'))->where('kind', $value)->exists()) {
            $fail(__('This discrepancy is recorded on these documents already.'));
        }
        if ($this->id && ($row = DB::table('discrepancies')->where('id', $this->id)->first()) && $row->is_auto && $row->kind !== $value) {
            $fail(__('The system found this discrepancy, so its kind stays as it is.'));
        }
    }

    /* ---------------- Bank facilities ---------------- */

    private function checkFacValid($value, Closure $fail): void
    {
        if (! $this->id && ($d = self::d($value)) && $d < now()->toDateString()) {
            $fail(__('A new limit is valid from today on, so its end date is today or later.'));
        }
    }

    private function checkFacLimit($value, Closure $fail): void
    {
        if (! $this->id || ! is_numeric($value)) {
            return;
        }
        $used = Lc::facilityUsed($this->id);
        $limit = round((float) $value * (float) ($this->in('exchange_rate') ?: 1), 2);
        if ($used > $limit + 0.005) {
            $fail(__('Loans of BDT :u are outstanding on this limit already.', ['u' => Export::money($used)]));
        }
    }

    /* ---------------- Export loans (packing credit, EDF) ---------------- */

    private function facility(): ?object
    {
        return is_numeric($this->in('bank_facility_id'))
            ? DB::table('bank_facilities')->whereNull('deleted_at')->where('id', $this->in('bank_facility_id'))->first() : null;
    }

    /** Packing credit and EDF are bank loans to the exporter: only on our own LC or contract, and only once bonded (D08). */
    private function checkLoanFacility($value, Closure $fail): void
    {
        $f = $this->facility();
        if (! $f) {
            return;
        }
        if (! Lc::bondedExporter() && ! $this->sameRow('export_loans', ['bank_facility_id', 'lc_id', 'sales_contract_id'])) {
            $fail(__('The company is not set up as a bonded exporter, so packing credit and EDF loans are not taken in its books. Turn on "Bonded exporter" in LC Desk settings once the bank has sanctioned the limit.'));
        } elseif (! in_array($f->facility_type, Lc::LOAN_FACILITIES, true)) {
            $fail(__('Pick a packing credit or EDF limit; this one is :t.', ['t' => Lc::label(Lc::FACILITY_TYPES, $f->facility_type)]));
        } elseif ($f->status !== 'Active') {
            $fail(__('This limit is not active.'));
        } elseif (($d = self::d($this->in('disbursed_on'))) && $f->valid_until && $d > self::d($f->valid_until)) {
            $fail(__('This limit was valid until :d.', ['d' => self::show($f->valid_until)]));
        }
    }

    private function checkLoanBase($value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $lc = Lc::lc($value);
        if (! $lc) {
            return;
        }
        if (! $lc->is_own) {
            $fail(__('This is a factory\'s LC, kept for tracking. Packing credit is taken only on our own LC.'));
        } elseif (($d = self::d($this->in('disbursed_on'))) && ($exp = self::d(Lc::terms($lc)['expires_on'])) && $d > $exp) {
            $fail(__('The LC expired on :d.', ['d' => self::show($exp)]));
        }
    }

    /** Within the limit's outstanding, and loans on one LC within its value. */
    private function checkLoanAmount($value, Closure $fail): void
    {
        $rate = (float) $this->in('exchange_rate');
        if (! is_numeric($value) || $rate <= 0) {
            return;
        }
        $bdt = round((float) $value * $rate, 2);
        if ($f = $this->facility()) {
            $used = Lc::facilityUsed((int) $f->id, $this->id);
            if ($used + $bdt > (float) $f->base_amount + 0.005) {
                $fail(__('The limit is BDT :l; BDT :u is outstanding, so BDT :r is left.', ['l' => Export::money($f->base_amount), 'u' => Export::money($used), 'r' => Export::money(max(0, (float) $f->base_amount - $used))]));

                return;
            }
        }
        if (is_numeric($this->in('lc_id')) && ($lc = Lc::lc($this->in('lc_id')))) {
            $lcBdt = round(Lc::terms($lc)['amount'] * (float) $lc->exchange_rate, 2);
            $on = Lc::loansOnLc((int) $lc->id, $this->id);
            if ($on + $bdt > $lcBdt + 0.005) {
                $fail(__('The LC is worth BDT :v; loans of BDT :u are on it already.', ['v' => Export::money($lcBdt), 'u' => Export::money($on)]));
            }
        }
    }
}
