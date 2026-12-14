<?php

namespace App\Rules;

use App\Lib\FinancialYears;
use App\Support\Finance;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Checks of the Finance setup forms that read more than one field or other rows (design 7.13, plan S47–S49).
 *
 * new FinanceCheck('what', $this->all(), $id): $in is the form, $id the row being edited (or null).
 */
class FinanceCheck implements ValidationRule
{
    private ?int $id;

    /** A rule side must be checked even when left blank, because some events have nothing to fill it from. */
    public bool $implicit = false;

    public function __construct(private string $check, private array $in = [], $id = null)
    {
        $this->implicit = in_array($check, ['rule_debit', 'rule_credit'], true);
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

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $method = 'check'.str_replace('_', '', ucwords($this->check, '_'));
        $this->{$method}($value, $fail);
    }

    /**
     * The bank account a bill is paid from (or money paid into) must hold the bill's currency: a dollar account
     * cannot carry a taka payment, or its dollar balance in the books goes wrong. The currency comes from the form,
     * else from the order or the claim.
     */
    private function checkPayAccount($value, Closure $fail): void
    {
        if (! $value) {
            return;
        }
        $account = DB::table('accounts')->where('id', $value)->first(['title', 'currency_id']);
        $currency = $this->in('currency_id')
            ?? ($this->in('order_id') ? DB::table('orders')->where('id', $this->in('order_id'))->value('currency_id') : null)
            ?? ($this->in('buyer_claim_id') ? DB::table('buyer_claims')->where('id', $this->in('buyer_claim_id'))->value('currency_id') : null);
        if (! $account || ! $currency) {
            return;
        }
        $held = $account->currency_id ?: Finance::baseCurrencyId();
        if ((int) $held !== (int) $currency) {
            $code = fn ($id) => DB::table('currencies')->where('id', $id)->value('code') ?: '?';
            $fail(__(':a holds :h, but this is in :c. Choose an account that holds :c.', ['a' => $account->title, 'h' => $code($held), 'c' => $code($currency)]));
        }
    }

    /** A ledger that takes postings: not a group heading, and active. */
    private static function postable($id): ?string
    {
        $l = DB::table('ledger_accounts')->where('id', $id)->first();
        if (! $l) {
            return null;
        }
        if ($l->is_group) {
            return __(':c :n is a group heading; choose a ledger under it.', ['c' => $l->code, 'n' => $l->name]);
        }
        if ($l->status !== 'Active') {
            return __(':c :n is not active.', ['c' => $l->code, 'n' => $l->name]);
        }

        return null;
    }

    /* ---------------- Posting rules ---------------- */

    /** Each side names a ledger, unless the event takes that side from the record (the bank account ...). */
    private function checkRuleDebit($value, Closure $fail): void
    {
        $this->side('debit', $value, $fail);
    }

    private function checkRuleCredit($value, Closure $fail): void
    {
        $this->side('credit', $value, $fail);
        if ($value && (int) $value === (int) $this->in('debit_ledger_id')) {
            $fail(__('The debit and the credit ledger must differ.'));
        }
    }

    private function side(string $side, $value, Closure $fail): void
    {
        $event = $this->in('event');
        if (! isset(Finance::EVENTS[$event])) {
            return;
        }
        $from = Finance::blankSide($event, $side);
        if (! $value) {
            if (! $from) {
                $fail(__('Choose the :s ledger: this event has nothing on its record to take it from.', ['s' => __($side)]));
            }

            return;
        }
        if ($problem = self::postable($value)) {
            $fail($problem);
        }
    }

    /** The money path tells the two buying-house flows apart; a direct export has only one. */
    private function checkRulePath($value, Closure $fail): void
    {
        if ($this->in('business_model') === 'direct' && $value && $value !== 'any') {
            $fail(__('A direct export has no money path; leave it on Any.'));
        }
    }

    /* ---------------- Month locks ---------------- */

    private function checkLockYear($value, Closure $fail): void
    {
        $y = DB::table('financial_years')->where('id', $value)->first();
        if ($y && $y->status !== 'Open') {
            $fail(__(':y is closed already, so its months need no lock.', ['y' => $y->name]));
        }
    }

    /** Only a month that has started can be locked, and only inside the year. */
    private function checkLockMonth($value, Closure $fail): void
    {
        $y = DB::table('financial_years')->where('id', $this->in('financial_year_id'))->first();
        if (! $y || ! is_numeric($value)) {
            return;
        }
        $first = null;
        foreach (Finance::months($y) as [$month, $label, $from]) {
            if ($month === (int) $value) {
                $first = $from;
            }
        }
        if (! $first) {
            $fail(__('That month is not inside :y.', ['y' => $y->name]));
        } elseif ($first > now()->toDateString()) {
            $fail(__('That month has not started yet.'));
        }
    }

    /* ---------------- Revaluation ---------------- */

    private function checkFxrDate($value, Closure $fail): void
    {
        $d = self::d($value);
        if (! $d) {
            return;
        }
        if (Finance::setting('finance.fx_revaluation') !== 'on') {
            $fail(__('Month-end revaluation is turned off in the Finance settings.'));

            return;
        }
        if ($p = FinancialYears::problemWith($d)) {
            $fail($p);
        }
        $from = date('Y-m-01', strtotime($d));
        $to = date('Y-m-t', strtotime($d));
        $other = DB::table('fx_revaluations')->whereNull('deleted_at')->where('status', 'Active')
            ->where('ledger_account_id', $this->in('ledger_account_id'))->where('currency_id', $this->in('currency_id'))
            ->whereBetween('revalued_on', [$from, $to])->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->exists();
        if ($other) {
            $fail(__('This ledger is already revalued in this currency for :m.', ['m' => date('F Y', strtotime($d))]));
        }
        // A later revaluation was measured after this one; changing this one would make it wrong.
        $later = DB::table('fx_revaluations')->whereNull('deleted_at')->where('status', 'Active')
            ->where('ledger_account_id', $this->in('ledger_account_id'))->where('currency_id', $this->in('currency_id'))
            ->where('revalued_on', '>', $to)->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->exists();
        if ($later) {
            $fail(__('A later month is already revalued for this ledger. Remove that one first.'));
        }
    }

    private function checkFxrCurrency($value, Closure $fail): void
    {
        if ($value && (int) $value === Finance::baseCurrencyId()) {
            $fail(__('Taka balances need no revaluation; choose a foreign currency.'));
        }
    }

    /** The ledger must be an asset or liability with a balance in that currency on the date. */
    private function checkFxrLedger($value, Closure $fail): void
    {
        $l = DB::table('ledger_accounts')->where('id', $value)->first();
        if (! $l) {
            return;
        }
        if ($problem = self::postable($value)) {
            $fail($problem);

            return;
        }
        if (! in_array($l->type, ['Asset', 'Liability'], true)) {
            $fail(__('Only asset and liability ledgers are revalued; income and expenses stay at the rate of their day.'));

            return;
        }
        $d = self::d($this->in('revalued_on'));
        if ($d && $this->in('currency_id') && ! Finance::foreignBalances($d, (int) $value, (int) $this->in('currency_id'), $this->id)) {
            $fail(__(':c :n has no balance in this currency on that date.', ['c' => $l->code, 'n' => $l->name]));
        }
    }

    /* ---------------- Tax rates ---------------- */

    private function checkTaxLedger($value, Closure $fail): void
    {
        if ($value && ($problem = self::postable($value))) {
            $fail($problem);

            return;
        }
        // Tax taken or owed sits on an asset (VAT/AIT at source) or a liability (VAT/TDS/VDS payable), never income.
        if ($value && ! in_array(DB::table('ledger_accounts')->where('id', $value)->value('type'), ['Asset', 'Liability'], true)) {
            $fail(__('Choose an asset ledger (tax taken at source) or a liability ledger (tax to pay).'));
        }
    }

    /** Two rates of the same tax and name may not be in force on the same day. */
    private function checkTaxPeriod($value, Closure $fail): void
    {
        $from = self::d($this->in('effective_from'));
        if (! $from || ! $this->in('tax_type')) {
            return;
        }
        $to = self::d($this->in('effective_to')) ?: '9999-12-31';
        $clash = DB::table('tax_rates')->whereNull('deleted_at')->where('status', 'Active')
            ->where('tax_type', $this->in('tax_type'))->where('name', $this->in('name'))
            ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))
            ->where('effective_from', '<=', $to)->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $from))
            ->first();
        if ($clash) {
            $fail(__('":n" is already in force from :f:t. End that rate first.', ['n' => $clash->name,
                'f' => Carbon::parse($clash->effective_from)->format('d M Y'), 't' => $clash->effective_to ? ' to '.Carbon::parse($clash->effective_to)->format('d M Y') : '']));
        }
    }

    /* ---------------- Post costing ---------------- */

    private function checkPcOrder($value, Closure $fail): void
    {
        $o = DB::table('orders')->where('id', $value)->first(['id', 'order_status', 'confirmed_at']);
        if ($o && ! $o->confirmed_at) {
            $fail(__('This order is not confirmed yet, so it has nothing to cost after the fact.'));
        }
    }

    /* ---------------- Bank statement lines ---------------- */

    private function checkStmtReconciliation($value, Closure $fail): void
    {
        $r = DB::table('bank_reconciliations')->whereNull('deleted_at')->where('id', $value)->first();
        if ($r && $r->closed_at) {
            $fail(__('This reconciliation is closed. Reopen it before adding statement lines.'));
        }
    }

    private function checkStmtDate($value, Closure $fail): void
    {
        $r = DB::table('bank_reconciliations')->whereNull('deleted_at')->where('id', $this->in('bank_reconciliation_id'))->first();
        $d = self::d($value);
        if ($r && $d && $d > $r->statement_date) {
            $fail(__('The statement ends on :d; a line cannot be later.', ['d' => Carbon::parse($r->statement_date)->format('d M Y')]));
        }
    }

    /** A statement line is money in or money out, never both, never neither. */
    private function checkStmtAmount($value, Closure $fail): void
    {
        $dr = (float) $this->in('debit');
        $cr = (float) $this->in('credit');
        if ($dr > 0 && $cr > 0) {
            $fail(__('A line is either money out or money in, not both.'));
        } elseif ($dr <= 0 && $cr <= 0) {
            $fail(__('Enter the amount as money out or money in.'));
        }
    }
}
