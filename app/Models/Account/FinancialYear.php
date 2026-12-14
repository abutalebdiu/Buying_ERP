<?php

namespace App\Models\Account;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;

/**
 * One accounting period — Step 2 of docs/accounting-plan.md.
 *
 * A year may be Open (entries may be dated inside it) or Closed (nothing may
 * be posted into it ever again, until an admin reopens it). Years may never
 * overlap, so any date belongs to at most one of them.
 *
 * This is **not** the `years` table. That one is a plain label list the
 * payroll screens pick a year name from; this one carries real dates and the
 * posting lock.
 */
class FinancialYear extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'closed_at'  => 'datetime',
    ];

    public const OPEN = 'Open';

    public const CLOSED = 'Closed';

    public const STATUSES = [self::OPEN, self::CLOSED];

    public function scopeOpen($query)
    {
        return $query->where('status', self::OPEN);
    }

    /** The year a date falls in, if any. */
    public function scopeCovering($query, string $date)
    {
        return $query->where('start_date', '<=', $date)->where('end_date', '>=', $date);
    }

    public function closedBy()
    {
        return $this->belongsTo(Admin::class, 'closed_by');
    }

    public function isClosed(): bool
    {
        return $this->status === self::CLOSED;
    }

    public function covers(string $date): bool
    {
        return $date >= $this->start_date->format('Y-m-d') && $date <= $this->end_date->format('Y-m-d');
    }

    /** "1 Jan 2026 — 31 Dec 2026" */
    public function range(): string
    {
        return $this->start_date->format('d M Y').' — '.$this->end_date->format('d M Y');
    }

    public function isCurrent(): bool
    {
        return $this->covers(date('Y-m-d'));
    }

    /**
     * Another year already using part of this range.
     *
     * Two periods overlap unless one ends before the other starts.
     */
    public static function overlapping(string $start, string $end, ?int $ignoreId = null): ?self
    {
        return static::where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->orderBy('start_date')
            ->first();
    }
}
