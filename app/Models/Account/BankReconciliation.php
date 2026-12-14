<?php

namespace App\Models\Account;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One account agreed against one bank statement — Step 5 of
 * docs/service-and-banking-plan.md.
 *
 * While it is open it is a worksheet: you tick off the cash book rows the
 * statement shows. Closing it freezes those rows — a reconciled entry cannot be
 * edited or deleted, the same way a closed financial year works — and records
 * the figures it was agreed on, so a movement entered later and dated earlier
 * cannot quietly change what was signed off.
 *
 * The arithmetic is in `App\Lib\Reconciliation`; this only stores it.
 */
class BankReconciliation extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'statement_date'    => 'date',
        'statement_balance' => 'float',
        'books_balance'     => 'float',
        'unpresented'       => 'float',
        'closed_at'         => 'datetime',
        'edit_at'           => 'datetime',
    ];

    /**
     * Set while a reopen is releasing its rows.
     *
     * Un-ticking a row is a save on a row that is still frozen at that instant,
     * so the guard has to be told this one is deliberate. Nothing else may set
     * it; see `App\Traits\LocksReconciled`.
     */
    public static bool $releasing = false;

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function entries()
    {
        return $this->hasMany(TransactionHistory::class, 'reconciliation_id');
    }

    public function closedby()
    {
        return $this->belongsTo(Admin::class, 'closed_by');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function scopeClosed($query)
    {
        return $query->whereNotNull('closed_at');
    }

    public function scopeOpen($query)
    {
        return $query->whereNull('closed_at');
    }

    public function isClosed(): bool
    {
        return (bool) $this->closed_at;
    }

    /** Backing store for closedIds(), which forget() clears. */
    private static ?array $closedIds = null;

    /**
     * The ids of every closed reconciliation.
     *
     * Read on every cash book save and delete, so it is remembered for the
     * request — and dropped the moment one is closed or reopened, because that
     * happens inside a request the guard then has to see.
     */
    public static function closedIds(): array
    {
        return self::$closedIds ??= self::closed()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public static function forget(): void
    {
        self::$closedIds = null;
    }
}
