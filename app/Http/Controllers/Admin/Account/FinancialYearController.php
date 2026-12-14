<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Lib\FinancialYears;
use App\Lib\YearEnd;
use App\Models\Account\FinancialYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Financial years — Step 2 of docs/accounting-plan.md.
 *
 * The screen owns the shape of the calendar: years never overlap, a year is
 * only closed once every earlier one is, and a year holding transactions is
 * never deleted. Whether a date may be posted is decided by
 * `App\Lib\FinancialYears`, which every money screen already calls.
 */
class FinancialYearController extends Controller
{
    public function index(Request $request)
    {
        $years = FinancialYear::orderByDesc('start_date')->get();

        // One page of years carries the (per-year) summaries; the flags below still read every year.
        $pager = \App\Lib\PageOf::collection($request, $years);
        $rows  = $pager->getCollection()->map(fn ($year) => [
            'year'    => $year,
            'summary' => FinancialYears::summary($year),
        ]);

        [$start, $end] = FinancialYears::nextRange();

        return view('admin.accounts.financialyears.index', [
            'rows'      => $rows,
            'pager'     => $pager,
            'current'   => $years->first(fn ($year) => $year->isCurrent()),
            'openCount' => $years->where('status', FinancialYear::OPEN)->count(),
            'orphans'   => FinancialYears::orphanCount(),
            'opening'   => FinancialYears::openingDate(),
            'nextStart' => $start,
            'nextEnd'   => $end,
            'nextName'  => FinancialYears::nextName($start, $end),
        ]);
    }

    public function store(Request $request)
    {
        FinancialYear::create($this->validated($request) + [
            'status'   => FinancialYear::OPEN,
            'entry_id' => auth('admin')->id(),
        ]);

        return back()->withNotify([['success', 'Financial year added']]);
    }

    public function update(Request $request, FinancialYear $financialyear)
    {
        if ($financialyear->isClosed()) {
            return back()->withNotify([['error', 'A closed year cannot be changed. Reopen it first.']]);
        }

        $data = $this->validated($request, $financialyear);

        // Narrowing a year must not leave recorded money outside every year.
        $this->assertStillCovered($financialyear, $data['start_date'], $data['end_date']);

        $financialyear->update($data + ['edit_id' => auth('admin')->id(), 'edit_at' => now()]);

        return back()->withNotify([['success', 'Financial year updated']]);
    }

    /**
     * Closing and reopening are `App\Lib\YearEnd`'s, not this screen's.
     *
     * This used to set the status itself: no checklist, no closing entry into retained
     * earnings (so `YearEnd::close()` then refused the year as "already closed"), and a
     * reopen open to any admin that could reach the route. One authority now — the same
     * seven blocking checks, the same closing entry, the same super-admin reopen — whichever
     * screen the button is on.
     */
    public function close(FinancialYear $financialyear)
    {
        try {
            $entry = YearEnd::close($financialyear);
        } catch (ValidationException $e) {
            return back()->withNotify([['error', collect($e->errors())->flatten()->implode(' ')]]);
        }

        return back()->withNotify([['success', "{$financialyear->name} is closed and {$entry->entry_no} posted. Nothing can be dated inside it now."]]);
    }

    public function reopen(FinancialYear $financialyear)
    {
        if ($refusal = YearEnd::reopenRefusal()) {
            return back()->withNotify([['error', $refusal]]);
        }

        try {
            YearEnd::reopen($financialyear);
        } catch (ValidationException $e) {
            return back()->withNotify([['error', collect($e->errors())->flatten()->implode(' ')]]);
        }

        return back()->withNotify([['success', "{$financialyear->name} is open again, and its closing entry is gone."]]);
    }

    public function destroy(FinancialYear $financialyear)
    {
        if ($financialyear->isClosed()) {
            return back()->withNotify([['error', 'A closed year cannot be removed. Reopen it first.']]);
        }

        $summary = FinancialYears::summary($financialyear);

        if ($summary['rows'] || $summary['orders'] || $summary['purchases'] || $summary['expenses']) {
            return back()->withNotify([['error', 'This year already holds transactions, so it cannot be removed.']]);
        }

        $financialyear->delete();

        return back()->withNotify([['success', 'Financial year removed']]);
    }

    // ------------------------------------------------------------------

    private function validated(Request $request, ?FinancialYear $year = null): array
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:60', Rule::unique('financial_years', 'name')->ignore($year?->id)],
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
            'note'       => 'nullable|string|max:500',
        ], [], ['start_date' => 'start date', 'end_date' => 'end date']);

        $data['start_date'] = date('Y-m-d', strtotime($data['start_date']));
        $data['end_date'] = date('Y-m-d', strtotime($data['end_date']));

        $months = (strtotime($data['end_date']) - strtotime($data['start_date'])) / 86400 / 30.4;

        if ($months > 18.5) {
            throw ValidationException::withMessages(['end_date' => 'A financial year cannot be longer than 18 months.']);
        }

        if ($clash = FinancialYear::overlapping($data['start_date'], $data['end_date'], $year?->id)) {
            throw ValidationException::withMessages([
                'start_date' => "{$clash->name} already covers {$clash->range()}, and two years cannot overlap.",
            ]);
        }

        return $data;
    }

    /** Refuse a range change that would orphan money already recorded. */
    private function assertStillCovered(FinancialYear $year, string $start, string $end): void
    {
        $others = FinancialYear::whereKeyNot($year->id)->get(['start_date', 'end_date']);

        $outside = DB::table('transaction_histories')
            ->whereNull('deleted_at')
            ->whereBetween('date', [$year->start_date->format('Y-m-d'), $year->end_date->format('Y-m-d')])
            ->whereNotBetween('date', [$start, $end])
            ->where(function ($query) use ($others) {
                foreach ($others as $other) {
                    $query->whereNotBetween('date', [$other->start_date->format('Y-m-d'), $other->end_date->format('Y-m-d')]);
                }
            })
            ->count();

        if ($outside) {
            throw ValidationException::withMessages([
                'start_date' => "{$outside} recorded transaction(s) would fall outside every financial year. Widen the range or create the neighbouring year first.",
            ]);
        }
    }
}
