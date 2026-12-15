<?php

namespace App\Rules;

use App\Support\Export;
use App\Support\Income;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Checks of the commission income, export money and claim forms that read more than one field or other rows
 * (design 7.12; Decisions Master D03, D04, D05; Bangladesh Bank export proceeds rules for the EXP).
 *
 * new IncomeCheck('what', $this->all(), $id): $in is the form, $id the row being edited (or null).
 */
class IncomeCheck implements ValidationRule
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

    private static function m($v): string
    {
        return Export::money($v);
    }

    private function saved(string $table): ?object
    {
        return $this->id ? DB::table($table)->where('id', $this->id)->first() : null;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $method = 'check' . str_replace('_', '', ucwords($this->check, '_'));
        $this->{$method}($value, $fail);
    }

    /* ---------------- Commission invoice (D03, D04, D05) ---------------- */

    /** Commission comes only on a buying-house order once it is confirmed (the rate is fixed then, D03). */
    private function checkCiOrder($value, Closure $fail): void
    {
        $o = Income::order($value);
        if (! $o) {
            return;
        }
        if ($o->business_model !== 'agency') {
            $fail(__('This is a direct export order. We earn commission only on buying-house orders.'));
        } elseif (! $o->confirmed_at || $o->order_status === 'Cancelled') {
            $fail(__('This order is not confirmed, so its commission is not fixed yet.'));
        } elseif (Income::orderEarned((int) $o->id) <= 0 && ! DB::table('order_details')->where('order_id', $o->id)->whereNull('deleted_at')->where('commission_amount', '>', 0)->exists()) {
            $fail(__('This order has no commission on its lines.'));
        }
        $this->fixedOnceMoney('order_id', $value, $fail);
    }

    /** Once money or a credit note stands on the invoice, what it bills stays as it is. */
    private function fixedOnceMoney(string $col, $value, Closure $fail): void
    {
        $inv = $this->saved('commission_invoices');
        if ($inv && (string) $inv->{$col} !== (string) $value
            && (Income::receivedOn((int) $inv->id) > 0 || Income::creditedOn((int) $inv->id) > 0)) {
            $fail(__('Money or a credit note stands on this invoice, so the order, shipment and payer stay as they are.'));
        }
    }

    /** Commission is billed on goods that have shipped, one invoice per payer per shipment. */
    private function checkCiShipment($value, Closure $fail): void
    {
        $s = Income::shipment($value);
        $o = Income::order($this->in('order_id'));
        if (! $s || ! $o) {
            return;
        }
        if ($s->stage !== 'shipped') {
            $fail(__('This shipment has not shipped yet. Commission is billed once the goods are on board.'));

            return;
        }
        $lines = Income::shipmentLines((int) $o->id, (int) $s->id);
        if (! $lines) {
            $fail(__(':s does not carry order :o.', ['s' => $s->code, 'o' => $o->oid]));

            return;
        }
        $payer = is_numeric($this->in('payer_id')) ? DB::table('users')->where('id', $this->in('payer_id'))->value('type') : null;
        $own = Income::shipmentLines((int) $o->id, (int) $s->id, $payer === 'factory' ? (int) $this->in('payer_id') : null);
        if (array_sum(array_column($own, 2)) <= 0) {
            $fail($payer === 'factory'
                ? __('This factory made none of the goods on :s for this order, so it owes no commission on it.', ['s' => $s->code])
                : __('The goods of this order on :s carry no commission.', ['s' => $s->code]));
        }
        $dup = DB::table('commission_invoices')->whereNull('deleted_at')->where('status', '!=', 'Inactive')->where('order_id', $o->id)
            ->where('shipment_id', $s->id)->where('payer_id', $this->in('payer_id'))->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->value('code');
        if ($dup) {
            $fail(__('Commission for this order on :s is already billed to this payer (:c). Change or cancel that invoice instead.', ['s' => $s->code, 'c' => $dup]));
        }
        $this->fixedOnceMoney('shipment_id', $value, $fail);
    }

    /**
     * Who pays the commission (D04). With the full payment through us the buyer's money comes to us and we keep
     * our commission from it, so the invoice is the buyer's. With commission only, the agreement says buyer or factory.
     */
    private function checkCiPayer($value, Closure $fail): void
    {
        $o = Income::order($this->in('order_id'));
        if (! $o || ! is_numeric($value)) {
            return;
        }
        $type = DB::table('users')->where('id', $value)->value('type');
        $agreed = $o->commission_agreement_id ? DB::table('commission_agreements')->where('id', $o->commission_agreement_id)->value('payer') : null;
        if ($o->money_path === 'pass_through' || $agreed === 'buyer') {
            if ((int) $value !== (int) $o->customer_id) {
                $fail($o->money_path === 'pass_through'
                    ? __('The full payment of this order comes through us, so the commission is billed to its buyer.')
                    : __('The commission agreement says the buyer pays, so bill the order\'s buyer.'));
            }
        } elseif ($agreed === 'factory') {
            if ($type !== 'factory' || ! in_array((int) $value, Income::orderFactories((int) $o->id), true)) {
                $fail(__('The commission agreement says the factory pays. Choose a factory that makes this order.'));
            }
        } elseif ((int) $value !== (int) $o->customer_id && ! in_array((int) $value, Income::orderFactories((int) $o->id), true)) {
            $fail(__('Bill the order\'s buyer or a factory that makes this order.'));
        }
        $this->fixedOnceMoney('payer_id', $value, $fail);
    }

    private function checkCiDate($value, Closure $fail): void
    {
        $on = Export::shippedOn(Income::shipment($this->in('shipment_id')));
        if ($on && self::d($value) && self::d($value) < $on->toDateString()) {
            $fail(__('The invoice date cannot be before the goods shipped (:d).', ['d' => self::show($on)]));
        }
    }

    /* ---------------- Commission receipt ---------------- */

    private function checkRcCharges($value, Closure $fail): void
    {
        if (is_numeric($value) && is_numeric($this->in('amount')) && (float) $value >= (float) $this->in('amount')) {
            $fail(__('Bank charges must be less than the money received.'));
        }
    }

    /** The amount still covers what is already set against invoices. */
    private function checkRcAmount($value, Closure $fail): void
    {
        if ($this->id && is_numeric($value) && (float) $value + 0.005 < ($a = Income::allocated($this->id))) {
            $fail(__(':a of this money is already set against invoices, so the amount cannot be less.', ['a' => self::m($a)]));
        }
    }

    /** A line of money set against a commission invoice: same payer and currency, no more than is open. */
    private function checkAlloc($value, Closure $fail): void
    {
        $r = is_numeric($this->in('commission_receipt_id')) ? DB::table('commission_receipts')->whereNull('deleted_at')->where('id', $this->in('commission_receipt_id'))->first() : null;
        $inv = is_numeric($this->in('commission_invoice_id')) ? DB::table('commission_invoices')->whereNull('deleted_at')->where('id', $this->in('commission_invoice_id'))->first() : null;
        if (! $r || ! $inv) {
            return;
        }
        if ((int) $r->payer_id !== (int) $inv->payer_id) {
            $fail(__('Invoice :i is billed to another party than the one who paid this money.', ['i' => $inv->code]));

            return;
        }
        if ((int) $r->currency_id !== (int) $inv->currency_id) {
            $fail(__('Invoice :i is in :c; this money came in :r.', ['i' => $inv->code, 'c' => Export::currencyCode($inv->currency_id), 'r' => Export::currencyCode($r->currency_id)]));

            return;
        }
        if ($inv->status === 'Inactive') {
            $fail(__('Invoice :i is cancelled.', ['i' => $inv->code]));

            return;
        }
        if (! is_numeric($value)) {
            return;
        }
        $open = Income::invoiceOpen($inv, $this->id);
        if ((float) $value > $open + 0.005) {
            $fail(__('Only :o is still open on invoice :i.', ['o' => self::m($open), 'i' => $inv->code]));
        }
        $left = (float) $r->amount - Income::allocated((int) $r->id, $this->id);
        if ((float) $value > $left + 0.005) {
            $fail(__('Only :l of this money is not yet set against invoices.', ['l' => self::m($left)]));
        }
    }

    /* ---------------- Bill sent to the bank for collection (no LC) ---------------- */

    private function checkBsInvoice($value, Closure $fail): void
    {
        $ci = Income::ci($value);
        if (! $ci) {
            return;
        }
        if ($ci->stage !== 'final') {
            $fail(__('Make the invoice final before sending it to the bank.'));
        } elseif (DB::table('shipments')->where('id', $ci->shipment_id)->value('stage') !== 'shipped') {
            $fail(__('The goods on this invoice have not shipped yet.'));
        } elseif ($ci->lc_id) {
            $fail(__('This invoice is under an LC. Its documents go to the bank under "Documents to Bank" in LC & Banking.'));
        }
    }

    private function checkBsDate($value, Closure $fail): void
    {
        $ci = Income::ci($this->in('commercial_invoice_id'));
        $on = $ci ? Export::shippedOn(Income::shipment($ci->shipment_id)) : null;
        if ($on && self::d($value) && self::d($value) < $on->toDateString()) {
            $fail(__('The documents cannot go to the bank before the goods shipped (:d).', ['d' => self::show($on)]));
        }
    }

    private function checkBsAmount($value, Closure $fail): void
    {
        $ci = Income::ci($this->in('commercial_invoice_id'));
        if ($ci && is_numeric($value) && (float) $value > (float) $ci->total + 0.005) {
            $fail(__('The bill cannot be more than the invoice total :t.', ['t' => self::m($ci->total)]));
        }
    }

    /* ---------------- Export money (realization) ---------------- */

    private function checkRlInvoice($value, Closure $fail): void
    {
        $ci = Income::ci($value);
        if (! $ci) {
            return;
        }
        if ($ci->stage !== 'final' || DB::table('shipments')->where('id', $ci->shipment_id)->value('stage') !== 'shipped') {
            $fail(__('Export money comes against a final invoice of goods that have shipped.'));

            return;
        }
        if ($ci->lc_id && ! DB::table('lc_document_submissions')->whereNull('deleted_at')->where('commercial_invoice_id', $ci->id)->exists()) {
            $fail(__('This invoice is under an LC and its documents are not with the bank yet. Record them under "Documents to Bank" first.'));
        }
        $saved = $this->saved('realizations');
        if ($saved && (int) $saved->commercial_invoice_id !== (int) $value && DB::table('realization_distributions')->where('realization_id', $saved->id)->exists()) {
            $fail(__('This money is already shared out, so its invoice stays as it is.'));
        }
    }

    private function checkRlDate($value, Closure $fail): void
    {
        $ci = Income::ci($this->in('commercial_invoice_id'));
        if (! $ci || ! self::d($value)) {
            return;
        }
        $on = Export::shippedOn(Income::shipment($ci->shipment_id));
        if ($on && self::d($value) < $on->toDateString()) {
            $fail(__('Export money cannot come before the goods shipped (:d).', ['d' => self::show($on)]));

            return;
        }
        $sub = $ci->lc_id
            ? DB::table('lc_document_submissions')->whereNull('deleted_at')->where('commercial_invoice_id', $ci->id)->min('submitted_on')
            : DB::table('bill_submissions')->whereNull('deleted_at')->where('commercial_invoice_id', $ci->id)->min('submitted_on');
        if ($sub && self::d($value) < self::d($sub)) {
            $fail(__('The documents went to the bank on :d; the money comes after that.', ['d' => self::show($sub)]));
        }
    }

    /** What has come in plus what is written off stays within the invoice. */
    private function checkRlAmount($value, Closure $fail): void
    {
        $ci = Income::ci($this->in('commercial_invoice_id'));
        if (! $ci || ! is_numeric($value)) {
            return;
        }
        $total = (float) $value + (float) $this->in('short_amount');
        if ($total <= 0) {
            $fail(__('Give the money received, or the amount written off as short.'));

            return;
        }
        $open = Income::ciOpen($ci, $this->id);
        if ($total > $open + 0.005) {
            $fail(__('Only :o of invoice :i is still to come (total :t).', ['o' => self::m($open), 'i' => $ci->code, 't' => self::m($ci->total)]));
        }
        if ($this->id && (float) $value - (float) $this->in('bank_charges') + 0.005 < ($d = Income::distributed($this->id))) {
            $fail(__(':d of this money is already shared out, so the money after bank charges cannot be less.', ['d' => self::m($d)]));
        }
    }

    private function checkRlCharges($value, Closure $fail): void
    {
        if (is_numeric($value) && (float) $value > 0 && (float) $value >= (float) $this->in('realized_amount')) {
            $fail(__('Bank charges must be less than the money received.'));
        }
    }

    /* ---------------- Where the export money goes ---------------- */

    private function realization(): ?object
    {
        return is_numeric($this->in('realization_id')) ? DB::table('realizations')->whereNull('deleted_at')->where('id', $this->in('realization_id'))->first() : null;
    }

    /** Only our own export money is shared out; the factory's (its LC, commission only) is tracking. */
    private function checkDistHead($value, Closure $fail): void
    {
        $r = $this->realization();
        $ci = $r ? Income::ci($r->commercial_invoice_id) : null;
        if ($ci && ! Income::ciIsOurs($ci)) {
            $fail(__('This export money is the factory\'s (we only track it), so it is not shared out here.'));
        }
    }

    private function checkDistAmount($value, Closure $fail): void
    {
        $r = $this->realization();
        if (! $r || ! is_numeric($value)) {
            return;
        }
        $left = Income::net($r) - Income::distributed((int) $r->id, $this->id);
        if ((float) $value > $left + 0.005) {
            $fail(__('Only :l of this money (after bank charges) is not yet shared out.', ['l' => self::m($left)]));
            return;
        }

        // Bangladesh Bank FEPD circular 26 (30 Jul 2026): commission taken out of export
        // money may be at most 5% of the invoice value. The limit is a setting; 0 turns it off.
        if ($this->in('head') === 'commission') {
            $pct = \App\Support\Commission::maxFromProceedsPct();
            $invoice = (float) $r->invoice_value;
            if ($pct > 0 && $invoice > 0) {
                $taken = (float) DB::table('realization_distributions')->where('realization_id', $r->id)->where('head', 'commission')
                    ->when($this->id, fn ($q) => $q->where('id', '<>', $this->id))->sum('amount');
                $cap = round($invoice * $pct / 100, 2);
                if ($taken + (float) $value > $cap + 0.005) {
                    $fail(__('Commission taken from export money can be at most :p% of the invoice value (:c); :t is already taken. Bangladesh Bank allows no more.', ['p' => rtrim(rtrim(number_format($pct, 2), '0'), '.'), 'c' => self::m($cap), 't' => self::m($taken)]));
                }
            }
        }
    }

    /** The record a share goes to must belong to this export and still have money open on it. */
    private function checkDistRef($value, Closure $fail): void
    {
        $r = $this->realization();
        $head = $this->in('head');
        if (! $r || ! is_numeric($value)) {
            return;
        }
        $ci = Income::ci($r->commercial_invoice_id);
        $amount = (float) $this->in('amount');
        $orders = DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
            ->where('l.shipment_id', $ci?->shipment_id)->distinct()->pluck('d.order_id')->map(fn ($v) => (int) $v)->all();
        if ($head === 'commission') {
            $inv = DB::table('commission_invoices')->whereNull('deleted_at')->where('id', $value)->first();
            if ($inv && ((int) $inv->shipment_id !== (int) $ci?->shipment_id)) {
                $fail(__('Commission invoice :i is for another shipment.', ['i' => $inv->code]));
            } elseif ($inv && (int) $inv->currency_id !== (int) $r->currency_id) {
                $fail(__('Commission invoice :i is in another currency.', ['i' => $inv->code]));
            } elseif ($inv && $amount > ($open = Income::invoiceOpen($inv, null, $this->id)) + 0.005) {
                $fail(__('Only :o is still open on commission invoice :i.', ['o' => self::m($open), 'i' => $inv->code]));
            }
        }
        if ($head === 'factory') {
            $p = DB::table('factory_payables')->whereNull('deleted_at')->where('id', $value)->first();
            if ($p && ! in_array((int) $p->order_id, $orders, true)) {
                $fail(__('Factory payable :p is for an order not on this shipment.', ['p' => $p->code]));
            } elseif ($p && $amount > ($open = Income::payableSettled($p, $this->id)['open']) + 0.005) {
                $fail(__('Only :o is still to pay on :p.', ['o' => self::m($open), 'p' => $p->code]));
            }
        }
        if ($head === 'btb' || $head === 'pc') {
            $debt = Income::refDebt($head, $value);
            if (! $debt) {
                return;
            }
            $row = $debt['row'];
            $mine = $head === 'btb'
                ? (($ci?->lc_id && (int) $row->master_lc_id === (int) $ci->lc_id) || ($ci?->sales_contract_id && (int) $row->sales_contract_id === (int) $ci->sales_contract_id))
                : (($ci?->lc_id && (int) $row->lc_id === (int) $ci->lc_id) || ($ci?->sales_contract_id && (int) $row->sales_contract_id === (int) $ci->sales_contract_id));
            if (! $mine) {
                $fail($head === 'btb' ? __('This BTB bill is not under the LC or contract of this export.') : __('This loan is not drawn on the LC or contract of this export.'));

                return;
            }
            if ($head === 'btb' && ! $row->accepted_on) {
                $fail(__('This BTB bill is not accepted yet.'));

                return;
            }
            $saved = $this->saved('realization_distributions');
            if ($head === 'btb' && $row->paid_on && ! ($saved && (int) $saved->btb_acceptance_id === (int) $row->id)) {
                $fail(__('This BTB bill was already paid on :d.', ['d' => self::show($row->paid_on)]));

                return;
            }
            $open = Income::debtOpen($head, $value, $this->id);
            $asDebt = Income::toDebt($amount, $r, $debt);
            if ($asDebt > $open + 0.005) {
                $code = Export::currencyCode($debt['currency_id']);
                $fail($head === 'btb'
                    ? __('Only :c :o of this BTB bill is still to pay (about :e of this money).', ['c' => $code, 'o' => self::m($open), 'e' => self::m(Income::fromDebt(max(0, $open), $r, $debt))])
                    : __('Only :c :o of loan :l is still to repay (about :e of this money).', ['c' => $code, 'o' => self::m($open), 'l' => $row->code, 'e' => self::m(Income::fromDebt(max(0, $open), $r, $debt))]));
            }
        }
    }

    /* ---------------- Factory payable (D04 pass-through) ---------------- */

    private function checkFpOrder($value, Closure $fail): void
    {
        $o = Income::order($value);
        if ($o && $o->money_path !== 'pass_through') {
            $fail(__('On this order the buyer pays the factory direct (commission only), so we owe the factory nothing.'));
        }
        $p = $this->saved('factory_payables');
        if ($p && (int) $p->order_id !== (int) $value) {
            $s = Income::payableSettled($p);
            if ($s['paid'] + $s['export'] + $s['notes'] + $s['recovered'] > 0) {
                $fail(__('Part of this payable is paid or set off, so its order and factory stay as they are.'));
            }
        }
    }

    private function checkFpFactory($value, Closure $fail): void
    {
        if (is_numeric($this->in('order_id')) && is_numeric($value) && ! in_array((int) $value, Income::orderFactories((int) $this->in('order_id')), true)) {
            $fail(__('This factory makes none of this order\'s lines.'));
        }
    }

    /** We owe the factory its price of what has shipped, less what is already booked as payable. */
    private function checkFpAmount($value, Closure $fail): void
    {
        if (! is_numeric($this->in('order_id')) || ! is_numeric($this->in('factory_id')) || ! is_numeric($value)) {
            return;
        }
        $owed = Income::factoryValue((int) $this->in('order_id'), (int) $this->in('factory_id'));
        $booked = Income::payablesFor((int) $this->in('order_id'), (int) $this->in('factory_id'), $this->id);
        if ($owed <= 0) {
            $fail(__('None of this factory\'s goods on this order have shipped yet.'));
        } elseif ((float) $value > $owed - $booked + 0.005) {
            $fail(__('The factory\'s price of what has shipped is :o; :b of it is already payable. At most :l more.', ['o' => self::m($owed), 'b' => self::m($booked), 'l' => self::m(max(0, $owed - $booked))]));
        }
        $p = $this->saved('factory_payables');
        if ($p) {
            $s = Income::payableSettled($p);
            if ((float) $value + 0.005 < $s['export'] + $s['notes'] + $s['recovered'] + (float) $this->in('paid_amount')) {
                $fail(__('Paid and set off already come to :s, so the amount cannot be less.', ['s' => self::m($s['export'] + $s['notes'] + $s['recovered'] + (float) $this->in('paid_amount'))]));
            }
        }
    }

    private function checkFpPaid($value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $p = $this->saved('factory_payables');
        $other = $p ? Income::payableSettled($p) : ['export' => 0, 'notes' => 0, 'recovered' => 0];
        if ((float) $value > (float) $this->in('amount') - $other['export'] - $other['notes'] - $other['recovered'] + 0.005) {
            $fail(__('Paid cannot be more than the amount less what export money, debit notes and claim deductions already settled (:s).', ['s' => self::m($other['export'] + $other['notes'] + $other['recovered'])]));
        }
    }

    private function checkFpRealization($value, Closure $fail): void
    {
        $r = is_numeric($value) ? DB::table('realizations')->whereNull('deleted_at')->where('id', $value)->first() : null;
        if (! $r || ! is_numeric($this->in('order_id'))) {
            return;
        }
        $ci = Income::ci($r->commercial_invoice_id);
        $on = DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
            ->where('l.shipment_id', $ci?->shipment_id)->where('d.order_id', $this->in('order_id'))->exists();
        if (! $on) {
            $fail(__('This export money is for a shipment that does not carry this order.'));
        }
    }

    /* ---------------- Buyer claims ---------------- */

    private function checkClOrder($value, Closure $fail): void
    {
        $o = Income::order($value);
        if ($o && is_numeric($this->in('buyer_id')) && (int) $o->customer_id !== (int) $this->in('buyer_id')) {
            $fail(__('This order is not the chosen buyer\'s.'));
        }
    }

    private function checkClShipment($value, Closure $fail): void
    {
        $s = Income::shipment($value);
        if (! $s || ! is_numeric($this->in('order_id'))) {
            return;
        }
        if ($s->stage !== 'shipped') {
            $fail(__('A claim is on goods that have shipped; :s has not.', ['s' => $s->code]));
        } elseif (! Income::shipmentLines((int) $this->in('order_id'), (int) $s->id)) {
            $fail(__(':s does not carry this order.', ['s' => $s->code]));
        }
    }

    private function checkClDate($value, Closure $fail): void
    {
        $s = Income::shipment($this->in('shipment_id'));
        $on = $s ? Export::shippedOn($s) : null;
        if (! $on && is_numeric($this->in('order_id'))) {
            $first = DB::table('shipments as s')->join('shipment_lines as l', 'l.shipment_id', '=', 's.id')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
                ->where('d.order_id', $this->in('order_id'))->where('s.stage', 'shipped')->min('s.bl_date');
            $on = $first ? Carbon::parse($first) : null;
            if (! $first) {
                $fail(__('Nothing of this order has shipped yet, so there is nothing to claim on.'));

                return;
            }
        }
        if ($on && self::d($value) && self::d($value) < $on->toDateString()) {
            $fail(__('A claim cannot come before the goods shipped (:d).', ['d' => self::show($on)]));
        }
    }

    private function checkClAgreed($value, Closure $fail): void
    {
        $stage = $this->in('stage');
        if (in_array($stage, ['agreed', 'settled'], true)) {
            if (! is_numeric($value) || (float) $value <= 0) {
                $fail(__('Give the amount agreed with the buyer. If nothing is agreed, the claim is rejected.'));
            } elseif ((float) $value > (float) $this->in('claimed_amount') + 0.005) {
                $fail(__('The agreed amount cannot be more than the claim.'));
            }
        }
    }

    /** Who bears the agreed amount: the factory and we, together exactly the agreed amount. */
    private function checkClShares($value, Closure $fail): void
    {
        if (! in_array($this->in('stage'), ['agreed', 'settled'], true)) {
            return;
        }
        $sum = (float) $this->in('factory_share') + (float) $this->in('own_share');
        if (abs($sum - (float) $this->in('agreed_amount')) > 0.005) {
            $fail(__('Factory share and our share come to :s; together they must be the agreed amount :a.', ['s' => self::m($sum), 'a' => self::m($this->in('agreed_amount'))]));
        }
        if ($this->id && (float) $this->in('factory_share') + 0.005 < ($r = Income::recovered($this->id))) {
            $fail(__(':r is already recovered from the factory, so its share cannot be less.', ['r' => self::m($r)]));
        }
    }

    private function checkClStage($value, Closure $fail): void
    {
        $c = $this->saved('buyer_claims');
        if ($c && $c->stage === 'settled' && $value !== 'settled') {
            $fail(__('A settled claim stays settled.'));
        }
        if ($value === 'rejected' && $this->id && (Income::recovered($this->id) > 0 || Income::claimCredited($this->id) > 0)) {
            $fail(__('Money is recovered or credited on this claim, so it cannot be rejected.'));
        }
        if ($value === 'open' && $this->id && Income::claimCredited($this->id) > 0) {
            $fail(__('A credit note stands on this claim, so it is agreed at least.'));
        }
    }

    private function checkClClaimed($value, Closure $fail): void
    {
        if ($this->id && is_numeric($value) && (float) $value + 0.005 < ($l = Income::claimLinesTotal($this->id))) {
            $fail(__('The claim lines come to :l, so the claim cannot be less.', ['l' => self::m($l)]));
        }
    }

    private function claimRow(): ?object
    {
        return Income::claim($this->in('buyer_claim_id'));
    }

    private function checkClLine($value, Closure $fail): void
    {
        $c = $this->claimRow();
        $line = is_numeric($this->in('order_detail_id')) ? DB::table('order_details')->where('id', $this->in('order_detail_id'))->first() : null;
        if (! $c || ! $line) {
            return;
        }
        if ((int) $line->order_id !== (int) $c->order_id) {
            $fail(__('This line is not on the claim\'s order.'));

            return;
        }
        $shipped = $c->shipment_id ? Export::onShipment((int) $c->shipment_id, (int) $line->id) : Export::shippedQty((int) $line->id, null, true);
        if (is_numeric($this->in('qty')) && (float) $this->in('qty') > $shipped + 0.0005) {
            $fail(__('Only :q pcs of this line shipped:on.', ['q' => Export::qty($shipped), 'on' => $c->shipment_id ? ' ' . __('on the claim\'s shipment') : '']));
        }
    }

    private function checkClLineAmount($value, Closure $fail): void
    {
        $c = $this->claimRow();
        if ($c && is_numeric($value) && (float) $value + Income::claimLinesTotal((int) $c->id, $this->id) > (float) $c->claimed_amount + 0.005) {
            $fail(__('The claim lines would come to more than the claim :c.', ['c' => self::m($c->claimed_amount)]));
        }
    }

    private function checkRecFactory($value, Closure $fail): void
    {
        $c = $this->claimRow();
        if ($c && is_numeric($value) && ! in_array((int) $value, Income::orderFactories((int) $c->order_id), true)) {
            $fail(__('This factory makes none of the claim\'s order.'));
        }
    }

    private function checkRecAmount($value, Closure $fail): void
    {
        $c = $this->claimRow();
        if (! $c || ! is_numeric($value)) {
            return;
        }
        if (! in_array($c->stage, ['agreed', 'settled'], true)) {
            $fail(__('Agree the claim with the buyer first; then the factory\'s share is known.'));

            return;
        }
        $left = (float) $c->factory_share - Income::recovered((int) $c->id, $this->id);
        if ((float) $value > $left + 0.005) {
            $fail(__('Only :l of the factory\'s share is still to recover.', ['l' => self::m(max(0, $left))]));
        }
        if ($this->in('method') === 'payable' && is_numeric($this->in('factory_id'))) {
            $room = Income::payableRoom((int) $c->order_id, (int) $this->in('factory_id')) - Income::deducted((int) $c->order_id, (int) $this->in('factory_id'), $this->id);
            if ((float) $value > $room + 0.005) {
                $fail(__('Only :r is still owed to this factory on this order, so no more can be deducted from its payment. Add its payable first, or choose another way.', ['r' => self::m(max(0, $room))]));
            }
        }
    }

    private function checkRecDate($value, Closure $fail): void
    {
        $c = $this->claimRow();
        if ($c && self::d($value) && self::d($c->claimed_on) && self::d($value) < self::d($c->claimed_on)) {
            $fail(__('A recovery cannot come before the claim (:d).', ['d' => self::show($c->claimed_on)]));
        }
    }

    /* ---------------- Credit and debit notes ---------------- */

    /** A credit note goes to a buyer (or commission payer), a debit note to a factory; at most one record behind it. */
    private function checkNoteParty($value, Closure $fail): void
    {
        $type = is_numeric($value) ? DB::table('users')->where('id', $value)->value('type') : null;
        $note = $this->in('note_type');
        if ($note === 'debit' && $type !== 'factory') {
            $fail(__('A debit note goes to a factory.'));
        }
        if ($note === 'credit' && ! in_array($type, ['buyer', 'customer', 'factory'], true)) {
            $fail(__('A credit note goes to a buyer or a factory that pays us commission.'));
        }
        $refs = array_filter([$this->in('buyer_claim_id'), $this->in('commission_invoice_id'), $this->in('factory_payable_id')]);
        if (count($refs) > 1) {
            $fail(__('Choose one record behind the note: a claim, a commission invoice or a factory payable.'));
        }
    }

    private function checkNoteRef($value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $note = $this->in('note_type');
        $party = (int) $this->in('party_id');
        $amount = (float) $this->in('amount');
        if ($this->in('buyer_claim_id') == $value && is_numeric($this->in('buyer_claim_id'))) {
            $c = Income::claim($value);
            if ($c && $note !== 'credit') {
                $fail(__('A claim is settled with the buyer by a credit note; the factory\'s share is a recovery.'));
            } elseif ($c && (int) $c->buyer_id !== $party) {
                $fail(__('This claim is another buyer\'s.'));
            } elseif ($c && ! in_array($c->stage, ['agreed', 'settled'], true)) {
                $fail(__('Agree the claim with the buyer first.'));
            } elseif ($c && $amount > ($l = (float) $c->agreed_amount - Income::claimCredited((int) $c->id, $this->id)) + 0.005) {
                $fail(__('Only :l of the agreed claim is not yet credited.', ['l' => self::m(max(0, $l))]));
            }
        } elseif ($this->in('commission_invoice_id') == $value && is_numeric($this->in('commission_invoice_id'))) {
            $inv = DB::table('commission_invoices')->whereNull('deleted_at')->where('id', $value)->first();
            if ($inv && $note !== 'credit') {
                $fail(__('A commission invoice is lowered by a credit note.'));
            } elseif ($inv && (int) $inv->payer_id !== $party) {
                $fail(__('This commission invoice is billed to another party.'));
            } elseif ($inv && $amount > ($o = Income::invoiceOpen($inv, null, null, $this->id)) + 0.005) {
                $fail(__('Only :o is still open on invoice :i.', ['o' => self::m(max(0, $o)), 'i' => $inv->code]));
            }
        } elseif ($this->in('factory_payable_id') == $value && is_numeric($this->in('factory_payable_id'))) {
            $p = DB::table('factory_payables')->whereNull('deleted_at')->where('id', $value)->first();
            if ($p && $note !== 'debit') {
                $fail(__('What we owe a factory is lowered by a debit note.'));
            } elseif ($p && (int) $p->factory_id !== $party) {
                $fail(__('This payable is another factory\'s.'));
            } elseif ($p && $amount > ($o = Income::payableSettled($p, null, $this->id)['open']) + 0.005) {
                $fail(__('Only :o is still to pay on :p.', ['o' => self::m(max(0, $o)), 'p' => $p->code]));
            }
        }
    }

    /** With no record behind it a note still needs its currency; with one, it takes the record's. */
    private function checkNoteCurrency($value, Closure $fail): void
    {
        $refs = array_filter([$this->in('buyer_claim_id'), $this->in('commission_invoice_id'), $this->in('factory_payable_id')]);
        if (! $refs && ! is_numeric($value)) {
            $fail(__('Choose the currency of the note.'));
        }
    }
}
