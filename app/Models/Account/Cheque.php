<?php

namespace App\Models\Account;

use App\Models\Admin;
use App\Models\HR\Employee;
use App\Models\User;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One cheque, on the payment that created it — Step 4 of
 * docs/service-and-banking-plan.md.
 *
 * **A cheque changes no balance.** The money is on the books the day the
 * payment is recorded, exactly as before; what the cheque adds is whether the
 * bank has seen it yet. That is the whole point: the gap between the two is
 * what Step 5's reconciliation explains, and it is why none of this touches
 * `Account::balance()`.
 *
 * Written only by `App\Lib\Cheques`, which is hooked onto the cash book itself
 * so a cheque cannot drift from the payment it belongs to.
 */
class Cheque extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'cheque_date'       => 'date',
        'deposited_at'      => 'datetime',
        'cleared_at'        => 'datetime',
        'bounced_at'        => 'datetime',
        'edit_at'           => 'datetime',
        'awaiting_reversal' => 'boolean',
    ];

    public const PENDING   = 'Pending';
    public const DEPOSITED = 'Deposited';
    public const CLEARED   = 'Cleared';
    public const BOUNCED   = 'Bounced';
    public const CANCELLED = 'Cancelled';

    /** Statuses that are still waiting on the bank. */
    public const OPEN = [self::PENDING, self::DEPOSITED];

    /** Statuses that are decided and cannot be decided again. */
    public const DECIDED = [self::CLEARED, self::BOUNCED, self::CANCELLED];

    /**
     * Every status, in the order a cheque travels through them.
     *
     * Spelled out rather than built as `OPEN + DECIDED`: `+` is an array union
     * on the integer keys, so it would keep OPEN's 0 and 1 and take only key 2
     * from DECIDED — leaving `Bounced` out of the list and the register's
     * Bounced filter quietly matching everything.
     */
    public const STATUSES = [self::PENDING, self::DEPOSITED, self::CLEARED, self::BOUNCED, self::CANCELLED];

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function moduletype()
    {
        return $this->belongsTo(ModuleType::class, 'module_id');
    }

    public function ledger()
    {
        return $this->belongsTo(TransactionHistory::class, 'transaction_history_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class, 'edit_id');
    }

    /** Customer and supplier both live in `users`; an employee does not. */
    public function customer()
    {
        return $this->belongsTo(User::class, 'party_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'party_id');
    }

    /** The name to print, whichever kind of party it is. */
    public function partyName(): ?string
    {
        if (!$this->party_id) {
            return null;
        }

        if ($this->party_type === 'employee') {
            return $this->employee?->name;
        }

        return $this->customer?->company_name ?: $this->customer?->name;
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', self::OPEN);
    }

    /** Bounced, and the payment behind it is still on the books. */
    public function scopeAwaitingReversal($query)
    {
        return $query->where('awaiting_reversal', 1);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /** Which of the lifecycle actions this cheque will accept right now. */
    public function allows(string $action): bool
    {
        return match ($action) {
            // Only an incoming cheque is deposited; we do not deposit one we wrote.
            'deposit' => $this->status === self::PENDING && $this->direction === 'in',
            'clear'   => in_array($this->status, self::OPEN, true),
            'bounce'  => in_array($this->status, self::OPEN, true),
            'cancel'  => in_array($this->status, self::OPEN, true),
            // Putting a wrongly decided cheque back in play; super admin only.
            'reopen'  => in_array($this->status, [self::CLEARED, self::CANCELLED], true),
            default   => false,
        };
    }

    public function statusTone(): string
    {
        return [
            self::PENDING   => 'warning text-dark',
            self::DEPOSITED => 'info',
            self::CLEARED   => 'success',
            self::BOUNCED   => 'danger',
            self::CANCELLED => 'secondary',
        ][$this->status] ?? 'secondary';
    }
}
