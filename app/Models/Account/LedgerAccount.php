<?php

namespace App\Models\Account;

use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * One line of the chart of accounts.
 *
 * A **group** holds children and never takes an entry; a **leaf** takes
 * entries and never holds children. `code` is what the journal engine looks
 * accounts up by, so it is never reused.
 *
 * Opening balances are stored as positive numbers and read through the
 * account's normal side: 5,000 on an Asset is 5,000 debit, 5,000 on a
 * Liability is 5,000 credit. A bank or cash account keeps its opening on the
 * `accounts` row instead, so there are never two figures to disagree.
 */
class LedgerAccount extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable;

    protected $guarded = ['id'];

    protected $casts = [
        'is_group'        => 'boolean',
        'is_system'       => 'boolean',
        'opening_balance' => 'float',
        'opening_date'    => 'date',
    ];

    public const TYPES = ['Asset', 'Liability', 'Equity', 'Income', 'Expense'];

    public const SUBTYPES = [
        'Asset'     => ['Current Asset', 'Fixed Asset'],
        'Liability' => ['Current Liability', 'Long-term Liability'],
        'Equity'    => ['Equity'],
        'Income'    => ['Direct Income', 'Other Income'],
        'Expense'   => ['Cost of Goods Sold', 'Operating Expense', 'Non-operating Expense'],
    ];

    /** Types whose balance grows on the debit side. */
    public const DEBIT_TYPES = ['Asset', 'Expense'];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    /** Accounts an entry may actually be posted to. */
    public function scopePostable($query)
    {
        return $query->where('is_group', false)->where('status', 'Active');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('code');
    }

    /** The cash/bank/tax account rows filed under this leaf. */
    public function accounts()
    {
        return $this->hasMany(Account::class, 'ledger_account_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function debitNormal(): bool
    {
        return in_array($this->type, self::DEBIT_TYPES, true);
    }

    /**
     * The opening balance to report.
     *
     * A linked cash or bank account carries its own, so that one is used and
     * the ledger's own field is left alone.
     */
    public function openingBalance(): float
    {
        // Rows an eager load brought in are only usable if they carry a status. One loaded with a fixed column list
        // that leaves it out would count as nothing at all — silently, which is how this once read zero — so those
        // fall back to asking the database.
        $loaded = $this->relationLoaded('accounts')
            && $this->accounts->every(fn ($account) => array_key_exists('status', $account->getAttributes()));

        if ($loaded ? $this->accounts->isNotEmpty() : $this->accounts()->exists()) {
            // Only an Active account's opening balance, because that is all Account::balance() counts. Counting an
            // inactive one here left the journal carrying money the account's own balance did not (ACC-05).
            return round((float) ($loaded
                ? $this->accounts->where('status', 'Active')->sum('opening_balance')
                : $this->accounts()->where('status', 'Active')->sum('opening_balance')), 2);
        }

        return round((float) $this->opening_balance, 2);
    }

    /** True while something points at this account, so it may not be removed. */
    public function inUse(): bool
    {
        if ($this->children()->exists() || $this->accounts()->exists()) {
            return true;
        }

        if (Schema::hasTable('expense_categories') && Schema::hasColumn('expense_categories', 'ledger_account_id')
            && \App\Models\Expense\ExpenseCategory::where('ledger_account_id', $this->id)->exists()) {
            return true;
        }

        // Step 3 onwards: an account that has been posted to is frozen.
        return Schema::hasTable('journal_lines')
            && \DB::table('journal_lines')->where('ledger_account_id', $this->id)->exists();
    }

    /**
     * The whole chart as a flat list in reading order, each row carrying its
     * depth. One query, no recursion against the database.
     *
     * @return \Illuminate\Support\Collection<int, static>
     */
    public static function tree($query = null)
    {
        $rows = ($query ?: static::query())->with('accounts:id,title,ledger_account_id,opening_balance,status')
            ->orderBy('code')->get();

        $byParent = $rows->groupBy('parent_id');
        $out      = collect();

        $walk = function ($parentId, int $depth) use (&$walk, $byParent, $out) {
            foreach ($byParent->get($parentId ?: '', collect()) as $row) {
                $row->depth = $depth;
                $out->push($row);
                $walk($row->id, $depth + 1);
            }
        };

        // Roots first: anything whose parent is missing from this result set.
        $ids = $rows->pluck('id')->flip();

        foreach ($rows as $row) {
            if ($row->parent_id === null || !$ids->has($row->parent_id)) {
                $row->depth = 0;
                $out->push($row);
                $walk($row->id, 1);
            }
        }

        return $out;
    }
}
