<?php

namespace App\Models\Account;

use App\Models\Admin;
use App\Traits\LocksClosedYears;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

/**
 * One double-entry journal entry — Step 3 of docs/accounting-plan.md.
 *
 * Debits equal credits, always: `App\Lib\Journal` is the only thing that should
 * write one, and it refuses anything that does not balance.
 *
 * An entry is never edited after the fact by a person and never deleted. It is
 * either restated by the engine, because the row it came from changed while its
 * year is open, or **reversed** — a second, opposite entry that points back at
 * it. Both stay on the books.
 */
class JournalEntry extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use LocksClosedYears, Searchable;

    protected $guarded = ['id'];

    protected $casts = [
        'date'      => 'date',
        'is_manual' => 'boolean',
        'total'     => 'float',
    ];

    public const POSTED   = 'Posted';
    public const REVERSED = 'Reversed';
    public const REVERSAL = 'Reversal';

    public function lines()
    {
        return $this->hasMany(JournalLine::class, 'journal_entry_id')->orderBy('sort')->orderBy('id');
    }

    public function year()
    {
        return $this->belongsTo(FinancialYear::class, 'financial_year_id');
    }

    public function moduletype()
    {
        return $this->belongsTo(ModuleType::class, 'module_id');
    }

    public function postedBy()
    {
        return $this->belongsTo(Admin::class, 'posted_by');
    }

    /** The entry this one cancels. */
    public function reverses()
    {
        return $this->belongsTo(self::class, 'reverses_entry_id');
    }

    /** The entry that cancelled this one. */
    public function reversal()
    {
        return $this->hasOne(self::class, 'reverses_entry_id');
    }

    public function scopePosted($query)
    {
        return $query->where('status', self::POSTED);
    }

    /** Entries that still count — a reversed one and its reversal both do. */
    public function scopeLive($query)
    {
        return $query->whereIn('status', [self::POSTED, self::REVERSED, self::REVERSAL]);
    }

    public function isReversed(): bool
    {
        return $this->status === self::REVERSED;
    }

    public function debit(): float
    {
        return round((float) $this->lines->sum('debit'), 2);
    }

    public function credit(): float
    {
        return round((float) $this->lines->sum('credit'), 2);
    }

    public function balances(): bool
    {
        return abs($this->debit() - $this->credit()) < 0.005;
    }
}
