<?php

namespace App\Models\Account;

use App\Models\Admin;
use App\Models\Expense\ExpensePaymentHistory;
use App\Models\HR\Loan;
use App\Models\HR\SalaryAdvance;
use App\Models\HR\SalaryPaymentHistory;
use App\Models\Service\ServiceInvoicePayment;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use App\Models\HR\ConveyanceAllowancePayment;

class Account extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable;

    protected $guarded = [];

    /** Set while saving: this save changes what the opening entry says. */
    protected bool $openingTouched = false;

    /**
     * An account's opening balance reaches the journal through the one opening entry (`OpeningBalances`), and this
     * keeps that entry right by itself whenever an account is created, edited, deactivated, re-filed or deleted
     * in a way that changes it — whichever screen or script does it (ACC-05 of docs/audit-2026-12-02.md).
     *
     * Checked BEFORE the row is written: if the period the books opened in is closed, the change is refused cleanly,
     * rather than leaving an account saved and the books behind.
     */
    protected static function booted(): void
    {
        static::saving(function (Account $account) {
            $account->openingTouched = $account->changesOpeningEntry();

            if ($account->openingTouched) {
                \App\Lib\OpeningBalances::assertEditable();
            }
        });

        static::saved(function (Account $account) {
            if ($account->openingTouched) {
                $account->openingTouched = false;
                \App\Lib\OpeningBalances::restate();
            }
        });

        static::deleting(function (Account $account) {
            // An account that anything points at is not deleted: the rows would be left pointing at nothing, and
            // the next time one of them is saved its journal entry is quietly dropped (ACC-07).
            if ($usage = $account->usage()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['account' => static::usageMessage($account, $usage)]);
            }

            if (abs($account->openingContribution()) > 0.004) {
                \App\Lib\OpeningBalances::assertEditable();
            }

            // Its informational Opening Balance row is the account's own, not a reason to keep it, and goes with it.
            TransactionHistory::where('module_id', 1)->where('module_invoice_id', $account->id)->get()->each->delete();
        });

        static::deleted(function (Account $account) {
            if (abs($account->openingContribution()) > 0.004) {
                \App\Lib\OpeningBalances::restate();
            }
        });
    }

    /** @var array<int, array{0: string, 1: string}>|null */
    private static ?array $referenceColumns = null;

    /** The columns that name a cash or bank account. (`ledger_account_id` is a line of the chart, a different thing.) */
    private const REFERENCE_COLUMNS = ['account_id', 'from_account_id', 'to_account_id', 'buyer_account_id', 'disposal_account_id'];

    /** What a table is called to the person reading why an account cannot be deleted. */
    private const USAGE_LABELS = [
        'transaction_histories' => 'cash book rows', 'order_payments' => 'customer payments', 'order_supplier_payments' => 'supplier payments',
        'order_return_payments' => 'sales return refunds', 'purchase_return_payments' => 'purchase return refunds',
        'customer_due_payments' => 'customer due payments', 'supplier_due_payments' => 'supplier due payments',
        'customer_advances' => 'customer advances', 'supplier_advances' => 'supplier advances',
        'deposits' => 'deposits', 'withdrawals' => 'withdrawals', 'account_transfers' => 'account transfers',
        'cheques' => 'cheques', 'bank_reconciliations' => 'bank reconciliations', 'tax_deductions' => 'tax deductions',
        'expense_payment_histories' => 'expense payments', 'salary_payment_histories' => 'salary payments',
        'salary_advances' => 'salary advances', 'loans' => 'employee loans', 'loan_returns' => 'employee loan repayments',
        'over_time_allowances' => 'overtime payments', 'festival_bonus_payments' => 'festival bonus payments',
        'conveyance_allowance_payments' => 'conveyance payments', 'provident_fund_transactions' => 'provident fund payments',
        'customer_loans' => 'customer loans', 'customer_loan_payments' => 'customer loan repayments',
        'official_loans' => 'official loans', 'official_loan_payments' => 'official loan repayments',
        'service_invoice_payments' => 'service payments', 'settlements' => 'settlements', 'assets' => 'fixed assets',
        'deposit_cash_advances' => 'cash advances', 'return_cash_advances' => 'cash advance returns', 'office_commissions' => 'office commissions',
    ];

    /**
     * Every table and column in the database that names a cash or bank account, read from the schema.
     *
     * Not a list written down here: there are 39 today, and the next money table somebody adds would be missing from a
     * hand-kept one — which is how an account could be deleted out from under it. Cached for the request.
     *
     * @return array<int, array{0: string, 1: string}> [table, column]
     */
    public static function referenceColumns(): array
    {
        if (self::$referenceColumns === null) {
            $marks = implode(',', array_fill(0, count(self::REFERENCE_COLUMNS), '?'));

            self::$referenceColumns = array_map(fn ($r) => [$r->t, $r->c], \DB::select(
                "select c.table_name as t, c.column_name as c
                   from information_schema.columns c
                   join information_schema.tables t on t.table_schema = c.table_schema and t.table_name = c.table_name and t.table_type = 'BASE TABLE'
                  where c.table_schema = database() and c.table_name <> 'accounts' and c.column_name in ({$marks})
                  order by c.table_name, c.column_name",
                self::REFERENCE_COLUMNS
            ));
        }

        return self::$referenceColumns;
    }

    /** Forget what was read from the schema (a harness that adds a table). */
    public static function forgetReferenceColumns(): void
    {
        self::$referenceColumns = null;
    }

    /**
     * What points at these accounts, in one query: [account id => [table => rows]], only for those that something points at.
     *
     * Rows count whether or not they are marked deleted — a soft-deleted payment can be restored, and would then point
     * at nothing. The one exception is an account's own informational Opening Balance row in the cash book (module 1),
     * which is not a reason to keep it.
     *
     * @param  array<int, int|string>  $ids
     * @return array<int, array<string, int>>
     */
    public static function usageFor(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $out = [];

        foreach (array_chunk($ids, 400) as $chunk) {
            $marks    = implode(',', array_fill(0, count($chunk), '?'));
            $parts    = [];
            $bindings = [];

            foreach (self::referenceColumns() as [$table, $column]) {
                // Identifiers come from information_schema, never from a request; anything unexpected is skipped, not run.
                if (!preg_match('/^[A-Za-z0-9_]+$/', $table . $column)) {
                    continue;
                }

                $where = "`{$column}` in ({$marks})";

                if ($table === 'transaction_histories') {
                    $where .= ' and (`module_id` is null or `module_id` <> 1)';
                }

                $parts[] = "select `{$column}` as account, '{$table}' as src from `{$table}` where {$where}";
                array_push($bindings, ...$chunk);
            }

            if (!$parts) {
                continue;
            }

            foreach (\DB::select('select account, src, count(*) as n from (' . implode(' union all ', $parts) . ') u group by account, src', $bindings) as $row) {
                $out[(int) $row->account][$row->src] = (($out[(int) $row->account][$row->src] ?? 0)) + (int) $row->n;
            }
        }

        return $out;
    }

    /** What points at this account, as [table => rows]. Empty when nothing does. */
    public function usage(): array
    {
        return $this->exists ? (static::usageFor([$this->id])[$this->id] ?? []) : [];
    }

    public static function usageMessage(Account $account, array $usage): string
    {
        arsort($usage);
        $named = [];

        foreach (array_slice($usage, 0, 4, true) as $table => $count) {
            $named[] = number_format($count) . ' ' . (self::USAGE_LABELS[$table] ?? str_replace('_', ' ', $table));
        }

        $more = count($usage) - count($named);

        return '"' . $account->title . '" cannot be deleted: it is used by ' . implode(', ', $named)
            . ($more > 0 ? " and {$more} more kind" . ($more > 1 ? 's' : '') . ' of record' : '')
            . ', and deleting it would leave them pointing at nothing. Set its status to Inactive instead.';
    }

    /**
     * What this account puts into the opening entry: its opening balance while it is Active, nothing otherwise.
     * The same rule as balance() and balanceMapFor(), so the journal and the account cannot disagree about it.
     */
    public function openingContribution(): float
    {
        // A new row that was not given a status takes the column's default, which is Active.
        return ($this->status ?? 'Active') === 'Active' ? round((float) $this->opening_balance, 2) : 0.0;
    }

    /** Does saving this account, as it stands, change what the opening entry says? */
    public function changesOpeningEntry(): bool
    {
        $after = $this->openingContribution();

        if (!$this->exists) {
            return abs($after) > 0.004;
        }

        $before = (new static())->setRawAttributes($this->getRawOriginal())->openingContribution();

        if (abs($before - $after) > 0.004) {
            return true;
        }

        // Same amount, but moved to a different line of the chart.
        return $this->isDirty('ledger_account_id') && abs($after) > 0.004;
    }

    /**
     * The informational "Opening Balance" row in the cash book (module 1). It moves no money — the journal skips it,
     * and balance() reads `opening_balance` — but the cash book lists it, so it follows the figure.
     */
    public function syncOpeningRow(): void
    {
        $amount = round((float) $this->opening_balance, 2);
        $row    = TransactionHistory::where('module_id', 1)->where('module_invoice_id', $this->id)->first();

        if ($amount <= 0) {
            $row?->delete();

            return;
        }

        if (!$row) {
            $row = new TransactionHistory([
                'date'              => now()->format('Y-m-d'),
                'year'              => now()->format('Y'),
                'invoice_no'        => '',
                'reference_no'      => '',
                'module_id'         => 1,
                'module_invoice_id' => $this->id,
                'advance_amount'    => 0,
                'cdf_type'          => 'NoDebitCredit',
                'payment_method_id' => $this->payment_method_id,
                'account_id'        => $this->id,
                'pre_balance'       => 0,
                'note'              => 'Opening Balance',
            ]);
        }

        $row->forceFill(['amount' => $amount, 'main_amount' => $amount, 'per_balance' => $amount])->save();

        if (!$row->txt_no) {
            $row->txt_no = 'TNH000' . $row->id;
            $row->save();
        }
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class,'payment_method_id');
    }


    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class, 'deleted_id');
    }


    public function opendingbalance($id)
    {
        $amount = Account::where('id',$id)->where('status','Active')->sum('opening_balance');
        return $amount;
    }

    public function orderpayment($id)
    {
        return OrderPayment::where('account_id',$id)->sum('amount');
    }

    public function orderreturnpayment($id)
    {
        return OrderReturnPayment::where('account_id',$id)->sum('amount');
    }


    public function supplierpayment($id)
    {
        return $amount = OrderSupplierPayment::where('account_id',$id)->sum('amount');
    }

    public function purchasereturnpayment($id)
    {
        return PurchaseReturnPayment::where('account_id',$id)->sum('amount');
    }

    public function deposit($id)
    {
        // Was `where('id', $id)` — the deposits PRIMARY KEY — which summed an
        // unrelated row and ignored the account's actual deposits. Every other
        // source method here filters on account_id; so does this one now.
        return Deposit::where('account_id',$id)->sum('amount');
    }

    public function widthdrawal($id)
    {
        return Withdrawal::where('account_id',$id)->sum('amount');
    }

    public function expense($id)
    {
        return ExpensePaymentHistory::where('account_id',$id)->sum('amount');
    }

    public function accounttransferplus($id)
    {
        return AccountTransfer::where('account_id',$id)->sum('amount');
    }

    public function accounttransferminues($id)
    {
        return AccountTransfer::where('from_account_id',$id)->sum('amount');
    }

    public function salaryadvance($id)
    {
        return SalaryAdvance::where('account_id',$id)->whereNotIn('status', ['Pending', 'Cancel', 'Deleted'])->sum('amount');
    }

    public function salarypaymenthistory($id)
    {
        return SalaryPaymentHistory::where('account_id',$id)->sum('amount');

    }

    public function loan($id)
    {
        // The sum handed over. Interest is owed on top and never left the account.
        return Loan::where('account_id',$id)->whereNotIn('status', ['Pending', 'Rejected', 'Deleted'])->sum('amount');
    }


    public function supplieradvance($id)
    {
        return SupplierAdvance::where('account_id',$id)->sum('amount');
    }

    public function customeradvance($id)
    {
        return CustomerAdvance::where('account_id',$id)->sum('amount');
    }

    public function servicepayment($id)
    {
        return ServiceInvoicePayment::where('account_id',$id)->sum('amount');
    }

    public function settlementplus($id)
    {
        return Settlement::where('account_id',$id)->where('type','Plus')->sum('amount');
    }

    public function settlementminus($id)
    {
        return Settlement::where('account_id',$id)->where('type','Minus')->sum('amount');
    }

    public function conveyanceallowancepayment($id)
    {
        return ConveyanceAllowancePayment::where('account_id',$id)->sum('amount');
    }

    public function customerduepayment($id)
    {
        return CustomerDuePayment::where('account_id', $id)->sum('amount');
    }

    public function supplierduepayment($id)
    {
        return SupplierDuePayment::where('account_id', $id)->sum('amount');
    }

    public function depositcashadvance()
    {
        return  DepositCashAdvance::where('account_id', $this->id)->where('type','Regular')->sum('amount');
    }

    public function returncashadvance()
    {
        return ReturnCashAdvance::where('account_id', $this->id)->sum('amount');
    }

    /**
     * VAT / AIT deducted at source, held against this account.
     *
     * Only the four holding accounts ever carry these, and both directions add
     * to their account: a sales deduction is what the government owes us, a
     * purchase deduction is what we owe the government. The account's title says
     * which way it points; the balance is the outstanding amount either way.
     */
    public function taxdeduction($id)
    {
        return TaxDeduction::where('account_id', $id)->sum('amount');
    }

    public function balance($id)
    {
        return self::opendingbalance($id)
            + self::taxdeduction($id)
            + self::customeradvance($id)
            + self::orderpayment($id)
            + self::deposit($id)
            - self::supplierpayment($id)
            + self::purchasereturnpayment($id)
            - self::expense($id)
            - self::widthdrawal($id)
            + self::accounttransferplus($id)
            - self::accounttransferminues($id)
            - self::orderreturnpayment($id)
            - self::salaryadvance($id)
            - self::salarypaymenthistory($id)
            - self::loan($id)
            + self::servicepayment($id)
            - self::supplieradvance($id)
            - self::supplierduepayment($id)
            + self::settlementplus($id)
            - self::settlementminus($id)
            - self::conveyanceallowancepayment($id)
            + self::customerduepayment($id)
            - self::depositcashadvance($id)
            + self::returncashadvance($id)
            + (self::otherMovements([$id])[$id] ?? 0);
    }

    /**
     * Every movement of money through an account that balance() does not have a method of its own for:
     * payroll payments, borrowings and fixed assets.
     *
     * This list is the single definition. `otherMovements()` sums it for `balance()` and
     * `balanceMapFor()`, and the Cash Register (`CashRegisterController`) reads the same list to build its
     * columns, so a source added here shows up in both — which is the only way the two stay equal. Adding
     * one anywhere else is how the register came to be 500 short of the account balances (RPT-01 of
     * docs/audit-2026-12-02.md).
     *
     * Each entry:
     *   label    the register's column heading
     *   query    a fresh Eloquent query, so the model's own scopes (soft deletes) apply here and in the register
     *   sign     +1 money in, -1 money out
     *   date     the column that dates the movement
     *   account  the column naming the account            (default account_id)
     *   amount   the column, or SQL expression, summed    (default amount)
     *
     * @return array<int, array{label: string, query: \Closure, sign: int, date: string, account?: string, amount?: string}>
     */
    public static function otherMovementSources(): array
    {
        return [
            ['label' => 'Overtime Paid',           'query' => fn () => \App\Models\HR\OverTimeAllowance::query(),                              'sign' => -1, 'date' => 'date'],
            ['label' => 'Employee Loan Repaid',    'query' => fn () => \App\Models\HR\LoanReturn::query(),                                     'sign' => 1,  'date' => 'date'],
            ['label' => 'Festival Bonus',          'query' => fn () => \App\Models\HR\FestivalBonusPayment::query(),                           'sign' => -1, 'date' => 'date'],
            ['label' => 'Provident Fund Paid Out', 'query' => fn () => \App\Models\HR\ProvidentFundTransaction::query()->where('type', 'withdrawal'), 'sign' => -1, 'date' => 'date'],
            ['label' => 'Loan Taken (Customer)',   'query' => fn () => CustomerLoan::query(),                                                  'sign' => 1,  'date' => 'date'],
            ['label' => 'Loan Repaid (Customer)',  'query' => fn () => CustomerLoanPayment::query(),                                           'sign' => -1, 'date' => 'date'],
            ['label' => 'Loan Taken (Official)',   'query' => fn () => OfficialLoan::query(),                                                  'sign' => 1,  'date' => 'date'],
            ['label' => 'Loan Repaid (Official)',  'query' => fn () => OfficialLoanPayment::query(),                                           'sign' => -1, 'date' => 'date'],
            // Fixed assets: what was paid for one, and what a sale of one brought in. Neither table has an
            // `amount` or `account_id` column, so these two say where to look (and match `Asset::ledgerSpec()`).
            ['label' => 'Fixed Asset Purchase', 'query' => fn () => \App\Models\Report\Asset::query()->where('funded_by_capital', 0), 'sign' => -1,
                'date' => 'purchase_date', 'account' => 'account_id', 'amount' => 'ROUND(price * IF(qty IS NULL OR qty < 1, 1, qty), 2)'],
            ['label' => 'Fixed Asset Sale',     'query' => fn () => \App\Models\Report\Asset::query()->whereNotNull('disposed_at'), 'sign' => 1,
                'date' => 'disposed_at', 'account' => 'disposal_account_id', 'amount' => 'disposal_amount'],
        ];
    }

    /**
     * Money moved by payroll payments, borrowings and fixed assets, net per account.
     * balance() and balanceMapFor() both use this; see otherMovementSources().
     */
    public static function otherMovements(array $ids): array
    {
        $net = [];

        foreach (self::otherMovementSources() as $source) {
            $column = $source['account'] ?? 'account_id';
            $amount = $source['amount'] ?? 'amount';

            foreach (($source['query'])()->whereIn($column, $ids)->groupBy($column)->selectRaw("{$column} AS account_id, SUM({$amount}) AS total")->get() as $row) {
                $net[$row->account_id ?? ''] = ($net[$row->account_id ?? ''] ?? 0) + $source['sign'] * $row->total;
            }
        }

        return $net;
    }
    public function transactionhistories()
    {
        return $this->hasMany(TransactionHistory::class,'account_id');
    }

    /**
     * Balances for many accounts at once, as [account_id => balance].
     *
     * balance() runs 22 SUM queries for a single account, so an account
     * listing that calls it per row costs 22 x rows. This produces the same
     * figures for a whole page in 22 grouped queries, whatever the page size.
     *
     * IMPORTANT: this deliberately mirrors balance() exactly, including its
     * quirks, so the two can never disagree:
     *   - opening_balance is only counted for accounts with status 'Active'
     *   - every table sums `amount`
     * If you change balance(), change this too.
     */
    public static function balanceMapFor(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        // [table class, foreign key, amount column, extra where] => grouped sums
        $sum = function (string $model, string $key, string $column = 'amount', array $where = []) use ($ids) {
            $query = $model::query()->whereIn($key, $ids);

            foreach ($where as $field => $value) {
                $query->where($field, $value);
            }

            return $query->groupBy($key)
                ->pluck(\DB::raw("SUM({$column})"), $key)
                ->all();
        };

        $opening = static::whereIn('id', $ids)->where('status', 'Active')
            ->groupBy('id')->pluck(\DB::raw('SUM(opening_balance)'), 'id')->all();

        $deposit = $sum(Deposit::class, 'account_id');

        $customerAdvance   = $sum(CustomerAdvance::class, 'account_id');
        $orderPayment      = $sum(OrderPayment::class, 'account_id');
        $supplierPayment   = $sum(OrderSupplierPayment::class, 'account_id');
        $purchaseReturn    = $sum(PurchaseReturnPayment::class, 'account_id');
        $expense           = $sum(\App\Models\Expense\ExpensePaymentHistory::class, 'account_id');
        $withdrawal        = $sum(Withdrawal::class, 'account_id');
        $transferPlus      = $sum(AccountTransfer::class, 'account_id');
        $transferMinus     = $sum(AccountTransfer::class, 'from_account_id');
        $orderReturn       = $sum(OrderReturnPayment::class, 'account_id');
        $salaryAdvance     = \App\Models\HR\SalaryAdvance::query()->whereIn('account_id', $ids)->whereNotIn('status', ['Pending', 'Cancel', 'Deleted'])
            ->groupBy('account_id')->pluck(\DB::raw('SUM(amount)'), 'account_id')->all();
        $salaryPayment     = $sum(\App\Models\HR\SalaryPaymentHistory::class, 'account_id');
        $loan              = \App\Models\HR\Loan::query()->whereIn('account_id', $ids)->whereNotIn('status', ['Pending', 'Rejected', 'Deleted'])
            ->groupBy('account_id')->pluck(\DB::raw('SUM(amount)'), 'account_id')->all();
        $other             = static::otherMovements($ids);
        $servicePayment    = $sum(\App\Models\Service\ServiceInvoicePayment::class, 'account_id');
        $supplierAdvance   = $sum(SupplierAdvance::class, 'account_id');
        $supplierDue       = $sum(SupplierDuePayment::class, 'account_id');
        $settlementPlus    = $sum(Settlement::class, 'account_id', 'amount', ['type' => 'Plus']);
        $settlementMinus   = $sum(Settlement::class, 'account_id', 'amount', ['type' => 'Minus']);
        $conveyance        = $sum(\App\Models\HR\ConveyanceAllowancePayment::class, 'account_id');
        $customerDue       = $sum(CustomerDuePayment::class, 'account_id');
        $depositCash       = $sum(DepositCashAdvance::class, 'account_id', 'amount', ['type' => 'Regular']);
        $returnCash        = $sum(ReturnCashAdvance::class, 'account_id');
        // Must mirror balance()'s taxdeduction(), or the accounts list would
        // report a different number than the account's own screen.
        $taxDeduction      = $sum(TaxDeduction::class, 'account_id');

        $map = [];
        foreach ($ids as $id) {
            $map[$id] = ($opening[$id]          ?? 0)
                      + ($customerAdvance[$id]  ?? 0)
                      + ($orderPayment[$id]     ?? 0)
                      + ($deposit[$id]          ?? 0)
                      - ($supplierPayment[$id]  ?? 0)
                      + ($purchaseReturn[$id]   ?? 0)
                      - ($expense[$id]          ?? 0)
                      - ($withdrawal[$id]       ?? 0)
                      + ($transferPlus[$id]     ?? 0)
                      - ($transferMinus[$id]    ?? 0)
                      - ($orderReturn[$id]      ?? 0)
                      - ($salaryAdvance[$id]    ?? 0)
                      - ($salaryPayment[$id]    ?? 0)
                      - ($loan[$id]             ?? 0)
                      + ($servicePayment[$id]   ?? 0)
                      - ($supplierAdvance[$id]  ?? 0)
                      - ($supplierDue[$id]      ?? 0)
                      + ($settlementPlus[$id]   ?? 0)
                      - ($settlementMinus[$id]  ?? 0)
                      - ($conveyance[$id]       ?? 0)
                      + ($customerDue[$id]      ?? 0)
                      - ($depositCash[$id]      ?? 0)
                      + ($returnCash[$id]       ?? 0)
                      + ($taxDeduction[$id]     ?? 0)
                      + ($other[$id]            ?? 0);
        }

        return $map;
    }
}
