<?php

namespace App\Lib;

use App\Models\Account\FinancialYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Which accounting period a date belongs to, and whether it may still be
 * posted into — Step 2 of docs/accounting-plan.md.
 *
 * One rule, enforced in one place: **a date in a closed year is refused.**
 * Every screen that moves money inherits it through `PostsToLedger` and
 * `PaymentLedger`, and from Step 3 the journal service calls the same guard.
 *
 * A date in no year at all is a configuration gap, not a mistake by the person
 * typing. Since the year pattern is fixed (whatever the last year used, the
 * next one follows it), the missing year ahead is created rather than refused;
 * a date *before* the books open is refused, because that money belongs in the
 * opening balances instead.
 */
class FinancialYears
{
    /** How far past the last year a date may auto-create one. */
    private const LOOK_AHEAD = 3;

    private static ?bool $installed = null;

    public static function installed(): bool
    {
        return self::$installed ??= Schema::hasTable('financial_years');
    }

    /** For tests and long-running processes. */
    public static function forget(): void
    {
        self::$installed = null;
    }

    public static function normalise($date): string
    {
        if (blank($date)) {
            return date('Y-m-d');
        }

        if ($date instanceof \DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        $stamp = strtotime((string) $date);

        return $stamp ? date('Y-m-d', $stamp) : date('Y-m-d');
    }

    /** The year a date falls in, or null when none covers it. */
    public static function for($date): ?FinancialYear
    {
        if (!self::installed()) {
            return null;
        }

        return FinancialYear::covering(self::normalise($date))->first();
    }

    /** The year today falls in. */
    public static function current(): ?FinancialYear
    {
        return self::for(date('Y-m-d'));
    }

    /** The day the books open — nothing may be dated before it. */
    public static function openingDate(): ?string
    {
        if (!self::installed()) {
            return null;
        }

        $first = FinancialYear::orderBy('start_date')->value('start_date');

        return $first ? self::normalise($first) : null;
    }

    /** Start and end of the year that would follow the last one. */
    public static function nextRange(): array
    {
        $last = self::installed() ? FinancialYear::orderByDesc('end_date')->first() : null;

        if (!$last) {
            // No years yet: the books open on 1 January of this calendar year.
            return [date('Y').'-01-01', date('Y').'-12-31'];
        }

        $start = date('Y-m-d', strtotime($last->end_date->format('Y-m-d').' +1 day'));
        $end = date('Y-m-d', strtotime($start.' +1 year -1 day'));

        return [$start, $end];
    }

    public static function nextName(string $start, string $end): string
    {
        $from = date('Y', strtotime($start));
        $to = date('Y', strtotime($end));

        return 'FY '.($from === $to ? $from : $from.'-'.$to);
    }

    /**
     * Make sure a year covers this date, creating the years ahead if the date
     * is simply past the last one. Returns null when it cannot be reached.
     */
    public static function ensureFor($date): ?FinancialYear
    {
        $date = self::normalise($date);

        if ($year = self::for($date)) {
            return $year;
        }

        $last = self::installed() ? FinancialYear::orderByDesc('end_date')->first() : null;

        if (!$last) {
            return null;
        }

        // Walk forward on paper first, so a date out of reach creates nothing.
        $cursor = $last->end_date->format('Y-m-d');
        $planned = [];

        for ($i = 0; $i < self::LOOK_AHEAD; $i++) {
            $start = date('Y-m-d', strtotime($cursor.' +1 day'));
            $end = date('Y-m-d', strtotime($start.' +1 year -1 day'));

            // Before the next year starts means a gap, not a date past the end.
            if ($date < $start || FinancialYear::overlapping($start, $end)) {
                return null;
            }

            $planned[] = [$start, $end];
            $cursor = $end;

            if ($date <= $end) {
                break;
            }
        }

        if (!$planned || $date > $cursor) {
            return null;
        }

        $year = null;

        foreach ($planned as [$start, $end]) {
            $year = FinancialYear::create([
                'name'       => self::nextName($start, $end),
                'start_date' => $start,
                'end_date'   => $end,
                'status'     => FinancialYear::OPEN,
                'note'       => 'Created automatically for a transaction dated in it.',
                'entry_id'   => auth('admin')->id(),
            ]);
        }

        return $year;
    }

    /**
     * Why this date cannot be posted, or null when it can.
     *
     * The year ahead is created on the way if that is all that was missing.
     */
    public static function problemWith($date): ?string
    {
        if (!self::installed() || !FinancialYear::exists()) {
            return null; // Before the years are set up, nothing is locked.
        }

        $date = self::normalise($date);
        $year = self::for($date) ?: self::ensureFor($date);

        if (!$year) {
            $opening = self::openingDate();

            if ($opening && $date < $opening) {
                return 'The books open on '.date('d M Y', strtotime($opening))
                    .', so nothing can be dated before it. Anything older belongs in the opening balances.';
            }

            return 'No financial year covers '.date('d M Y', strtotime($date))
                .'. Create it under Accounts & Money → Financial Years first.';
        }

        if ($year->isClosed()) {
            return $year->name.' ('.$year->range().') is closed, so nothing can be posted into it. '
                .'Use a date in an open year, or reopen the year first.';
        }

        // A month closed on the Finance Desk (design 7.13, period_locks) takes no entries either.
        if (\App\Support\Finance::monthLocked($year->id, $date)) {
            return date('F Y', strtotime($date)).' is locked, so nothing can be posted into it. '
                .'Use a date in an open month, or unlock the month on the Finance Desk first.';
        }

        return null;
    }

    public static function allows($date): bool
    {
        return self::problemWith($date) === null;
    }

    /**
     * Refuse the save outright. Called from the model guards, so a screen that
     * forgets the validation rule still cannot write into a closed year.
     */
    public static function guard($date, string $field = 'date'): void
    {
        if ($problem = self::problemWith($date)) {
            throw ValidationException::withMessages([$field => $problem]);
        }
    }

    /**
     * What is already recorded inside a year, so closing it is an informed
     * decision rather than a guess.
     */
    public static function summary(FinancialYear $year): array
    {
        $from = $year->start_date->format('Y-m-d');
        $to = $year->end_date->format('Y-m-d');

        $cash = DB::table('transaction_histories')
            ->whereBetween('date', [$from, $to])
            ->whereNull('deleted_at')
            ->selectRaw("count(*) total_rows,
                coalesce(sum(case when cdf_type = 'credit' then amount else 0 end), 0) credit,
                coalesce(sum(case when cdf_type = 'debit'  then amount else 0 end), 0) debit")
            ->first();

        return [
            'rows'      => (int) ($cash->total_rows ?? 0),
            'credit'    => round((float) ($cash->credit ?? 0), 2),
            'debit'     => round((float) ($cash->debit ?? 0), 2),
            'orders'    => self::countIn('orders', $from, $to),
            'purchases' => self::countIn('purchses', $from, $to),
            'expenses'  => self::countIn('expenses', $from, $to),
        ];
    }

    /** Ledger rows whose date falls in no financial year at all. */
    public static function orphanCount(): int
    {
        if (!self::installed() || !FinancialYear::exists()) {
            return 0;
        }

        $years = FinancialYear::orderBy('start_date')->get(['start_date', 'end_date']);

        return (int) DB::table('transaction_histories')
            ->whereNull('deleted_at')
            ->where(function ($query) use ($years) {
                foreach ($years as $year) {
                    $query->whereNotBetween('date', [$year->start_date->format('Y-m-d'), $year->end_date->format('Y-m-d')]);
                }
            })
            ->count();
    }

    private static function countIn(string $table, string $from, string $to): int
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'date')) {
            return 0;
        }

        return (int) DB::table($table)
            ->whereBetween('date', [$from, $to])
            ->when(Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->count();
    }
}
