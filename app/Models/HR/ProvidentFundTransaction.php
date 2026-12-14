<?php

namespace App\Models\HR;

use App\Models\Account\Account;
use App\Models\Account\PaymentMethod;
use App\Models\Admin;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * One movement in an employee's provident fund.
 *
 * The fund is a running balance per employee, and this is its ledger. Five
 * kinds of movement, four of which add and one of which subtracts:
 *
 *   opening    — the balance carried in from before this system;
 *   employee   — the member's own monthly contribution, deducted from salary;
 *   employer   — the company's matching contribution, which is not a deduction;
 *   profit     — interest credited on the balance, normally once a year;
 *   withdrawal — money paid out, on settlement or an allowed advance.
 *
 * `amount` is always stored positive and the sign comes from the type, so a
 * report can total contributions and withdrawals separately without a CASE over
 * every row. `balance_after` is a cached running total — convenient, but never
 * the authority: it is recomputed by rebuildBalances() whenever rows change,
 * because a back-dated entry moves every balance after it.
 */
class ProvidentFundTransaction extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module' => 27,
            'direction' => 'debit',
            'amount' => $this->type === 'withdrawal' ? (float) $this->amount : 0.0,
            'number' => 'PFW' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT),
            'date' => $this->date,
            'client' => $this->employee_id,
            'note' => 'Provident fund withdrawal',
        ];
    }

    use Searchable;
    use SoftDeletes;

    protected static function booted(): void
    {
        // A forfeiture posts its own journal entry (no cash moves), so deleting
        // the row has to reverse that entry or the books keep the reduction.
        static::deleted(function (self $row) {
            if ($row->isForfeiture()) {
                \App\Lib\Journal::remove('pf.forfeit', $row->id);
            }
        });
    }

    /** Company share taken back: a withdrawal that paid nobody. */
    public function isForfeiture(): bool
    {
        return $this->type === 'withdrawal' && !$this->account_id;
    }

    protected $guarded = [];

    /** Movements that add to the fund. Anything else takes away. */
    public const CREDIT_TYPES = ['opening', 'employee', 'employer', 'profit'];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function month()
    {
        return $this->belongsTo(Month::class, 'month_id');
    }

    public function year()
    {
        return $this->belongsTo(Year::class, 'year_id');
    }

    public function salarygenerate()
    {
        return $this->belongsTo(SalaryGenerate::class, 'salary_generate_id');
    }

    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    /** The amount as it affects the balance: negative for a withdrawal. */
    public function signedAmount(): float
    {
        return in_array($this->type, self::CREDIT_TYPES, true)
            ? (float) $this->amount
            : -(float) $this->amount;
    }

    /**
     * One employee's fund balance, summed from the rows rather than read from
     * a cached column — the only figure safe to pay a settlement against.
     */
    public static function balanceFor($employeeId): float
    {
        $credits = (float) static::where('employee_id', $employeeId)
            ->where('status', 'Active')
            ->whereIn('type', self::CREDIT_TYPES)
            ->sum('amount');

        $debits = (float) static::where('employee_id', $employeeId)
            ->where('status', 'Active')
            ->whereNotIn('type', self::CREDIT_TYPES)
            ->sum('amount');

        return round($credits - $debits, 2);
    }

    /**
     * Recompute the cached running balance for one employee.
     *
     * Ordered by date then id, so entries made out of order still produce a
     * statement that reads correctly top to bottom. Cheap — a member has a
     * couple of rows a month — and run after every write, which is what keeps
     * balance_after from quietly going stale.
     */
    public static function rebuildBalances($employeeId): void
    {
        $running = 0.0;

        $rows = static::where('employee_id', $employeeId)
            ->where('status', 'Active')
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'type', 'amount']);

        foreach ($rows as $row) {
            $running += in_array($row->type, self::CREDIT_TYPES, true)
                ? (float) $row->amount
                : -(float) $row->amount;

            // Written straight to the table: touching the model here would
            // bump updated_at on rows nothing has actually changed about.
            DB::table('provident_fund_transactions')
                ->where('id', $row->id)
                ->update(['balance_after' => round($running, 2)]);
        }
    }
}
