<?php


namespace App\Traits;

use Carbon\Carbon;

trait ProcessByDate
{
    /**
     * Process date range from request and return in format of array
     *
     * @param $range
     * @return array
     */
    public function processByDate($range)
    {
        $dateRange = array_map('trim', explode(',', (string) $range));

        // A range arriving without its comma used to raise "undefined array
        // key 1"; treat a single date as a one-day window.
        $startDate = $dateRange[0] ?? '';
        $endDate   = $dateRange[1] ?? $startDate;

        return [$startDate, $endDate];
    }

    /**
     * Limit a query to the report period by the date the business happened.
     *
     * Reports used to filter on `created_at`, the moment a row was typed in. A sale dated 3 March that was entered
     * on 30 November then landed in November: 13 of 14 live orders and every payment sat in a different month from
     * their own date (RPT-02 of docs/audit-2026-12-02.md). `date` is what the journal, Profit & Loss and the dashboard
     * use, so it is what these use. A row with no date falls back to the day it was entered rather than vanishing.
     *
     * NOT for returns, damages and stock adjustments. They have no business date of their own, and everything here
     * dates them by when they were entered, as ProfitLoss does: filter those on `created_at` directly.
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     */
    protected function wherePeriod($query, $from, $to, string $column = 'date')
    {
        // The column is written into the SQL, so it can only ever be a plain column name — never something a
        // person typed, even if a later caller passes one by mistake.
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $column)) {
            throw new \InvalidArgumentException('wherePeriod() takes a column name, not an expression.');
        }

        return $query->whereBetween(\DB::raw("COALESCE(`{$column}`, `created_at`)"), [$from, $to]);
    }

    /**
     * The first day of the current week, the single definition both week filters use.
     * Monday to Sunday, as `last_week` always was; the business has not said otherwise (RPT-04).
     */
    protected function weekStart(): Carbon
    {
        return Carbon::today()->startOfWeek(Carbon::MONDAY);
    }

    /** True for a real calendar date written as Y-m-d (2026-02-30 is not one). */
    protected function isCalendarDate($value): bool
    {
        if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /**
     * Process date range from request and return in format of array
     *
     * @param  Request $request
     * @return array
     */
    public function processByDateRange($request)
    {
        $from = '';
        $to = '';

        if($request->range) {
            $dateRange = $this->processByDate($request->range);
            $from = $dateRange[0];
            $to = $dateRange[1];
        }

        // The report filter bar posts two plain date inputs rather than a
        // comma-joined `range`, so it keeps working with JavaScript off. Either
        // bound alone is treated as a single-day window. Checked after `range`
        // so an explicit pair from the bar wins over an older-style link.
        if($request->start_date || $request->end_date) {
            $from = $request->start_date ?: $request->end_date;
            $to   = $request->end_date ?: $request->start_date;
        }

        // A typed range must be two real calendar dates. Anything else is ignored rather than sent to the database
        // (it matched nothing, silently), and a reversed pair is put the right way round (RPT-04).
        if ($from !== '' || $to !== '') {
            if (!$this->isCalendarDate($from) || !$this->isCalendarDate($to)) {
                $from = '';
                $to = '';
            } elseif ($from > $to) {
                [$from, $to] = [$to, $from];
            }
        }

        if($request->filter == 'today') {
            $from = date('Y-m-d');
            $to = date('Y-m-d');
        }elseif($request->filter == 'yesterday') {
            $from = date('Y-m-d', strtotime('-1 days'));
            $to = date('Y-m-d', strtotime('-1 days'));
        }elseif ($request->filter == 'this_week') {
            $from = $this->weekStart()->format('Y-m-d');
            $to = Carbon::today()->format('Y-m-d');
        }elseif ($request->filter == 'last_week') {
            $from = $this->weekStart()->subWeek()->format('Y-m-d');
            $to = $this->weekStart()->subDay()->format('Y-m-d');
        }elseif ($request->filter == 'this_month') {
            $from = date('Y-m-01');
            $to = date('Y-m-t');
        }elseif ($request->filter == 'last_month') {
            $from = date('Y-m-01', strtotime('-1 months'));
            $to = date('Y-m-t', strtotime('-1 months'));
        }elseif($request->filter == 'custom') {

        }

        // Default: the current month, first day to last day.
        //
        // Before this, both bounds were left empty and every report ran
        // BETWEEN ' 00:00:00' AND ' 23:59:59' — MySQL casts those to the zero
        // date and they matched nothing, which is why an unfiltered report
        // showed zeros everywhere. That was then defaulted to the whole history;
        // a report opened from the menu now shows this month instead, which is
        // what the filter bar shows in its two date boxes.
        if ($from === '') {
            $from = date('Y-m-01');
        }

        if ($to === '') {
            $to = date('Y-m-t');
        }

        $from = $from.' 00:00:00';
        $to = $to.' 23:59:59';

        return [$from, $to];
    }
}
