<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Lib\YearEnd;
use App\Models\Account\FinancialYear;
use App\Traits\PrintTrait;
use Illuminate\Http\Request;

/**
 * Closing a financial year — Step 11 of docs/accounting-plan.md.
 *
 * The checklist is the point of the screen. Closing is easy; closing a year
 * that was not ready is the expensive mistake, so every item is a real check
 * against the data and the blocking ones cannot be waved through without
 * saying so out loud.
 */
class YearEndController extends Controller
{
    use PrintTrait;

    public function index(Request $request)
    {
        $year = $request->year_id
            ? FinancialYear::findOrFail($request->year_id)
            : (FinancialYear::open()->orderBy('start_date')->first() ?: FinancialYear::orderByDesc('start_date')->first());

        if (!$year) {
            return back()->withNotify([['error', 'There is no financial year to close.']]);
        }

        $checklist = YearEnd::checklist($year);

        return view('admin.accounts.yearend.index', [
            'years'     => FinancialYear::orderByDesc('start_date')->get(),
            'year'      => $year,
            'checklist' => $checklist,
            'blockers'  => array_values(array_filter($checklist, fn ($i) => $i['blocking'] && $i['count'] > 0)),
            'warnings'  => array_values(array_filter($checklist, fn ($i) => !$i['blocking'] && $i['count'] > 0)),
            'preview'   => $preview = YearEnd::preview($year),
            // the closing entry's lines, a page at a time (the totals under them still add every line)
            'lines'     => \App\Lib\PageOf::collection($request, collect($preview['lines']), 50, 'lines_page'),
            'closing'   => YearEnd::closingEntry($year),
        ]);
    }

    public function close(Request $request, FinancialYear $financialyear)
    {
        $request->validate(['confirm' => 'required|accepted']);

        $entry = YearEnd::close($financialyear, $request->boolean('force') && auth('admin')->id() === 1);

        return to_route('admin.yearend.index', ['year_id' => $financialyear->id])
            ->withNotify([['success', $financialyear->name . ' is closed. ' . $entry->entry_no . ' posted.']]);
    }

    public function reopen(Request $request, FinancialYear $financialyear)
    {
        if ($refusal = YearEnd::reopenRefusal()) {
            return back()->withNotify([['error', $refusal]]);
        }

        YearEnd::reopen($financialyear);

        return to_route('admin.yearend.index', ['year_id' => $financialyear->id])
            ->withNotify([['success', $financialyear->name . ' is open again, and its closing entry is gone.']]);
    }

    /** The whole year in one document. */
    public function statement(Request $request, FinancialYear $financialyear)
    {
        $data = [
            'range_date' => $financialyear->start_date->format('Y-m-d') . 'to' . $financialyear->end_date->format('Y-m-d'),
            'report'     => YearEnd::statement($financialyear),
        ];

        if ($request->print_type) {
            return $this->print($request, 'closingstatement', $data);
        }

        return view('admin.accounts.yearend.statement', $data);
    }
}
