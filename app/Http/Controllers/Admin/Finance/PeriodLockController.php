<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\PeriodLockRequest;
use App\Models\Finance\PeriodLock;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Month Locks — made by `php artisan erp:make-crud period_locks --module=Finance`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PeriodLockController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Financial Year' => 'financialYear.name',
            'Month' => 'month',
            'Why Locked' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PeriodLock::query()
            ->with(['entryuser:id,name', 'financialYear'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Month Lock List')) {
            return $file;
        }

        $data['periodlocks'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.finance.periodlocks.inc.table', $data)) {
            return $response;
        }

        $data['total'] = PeriodLock::count();

        return view('admin.finance.periodlocks.view', $data);
    }

    public function create()
    {
        return view('admin.finance.periodlocks.create', $this->lookups());
    }

    public function store(PeriodLockRequest $request)
    {
        PeriodLock::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Month Lock successfully added'];

        return $this->backTo('admin.periodlock.index')->withNotify($notify);
    }

    public function show(PeriodLock $periodlock)
    {
        $related = [];

        return view('admin.finance.periodlocks.show', compact('periodlock', 'related'));
    }

    public function edit(PeriodLock $periodlock)
    {
        return view('admin.finance.periodlocks.edit', array_merge(compact('periodlock'), $this->lookups($periodlock)));
    }

    public function update(PeriodLockRequest $request, PeriodLock $periodlock)
    {
        $periodlock->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Month Lock successfully updated'];

        return $this->backTo('admin.periodlock.index')->withNotify($notify);
    }

    public function destroy(PeriodLock $periodlock)
    {
        try {
            $periodlock->update(['deleted_id' => auth('admin')->id()]);
            $periodlock->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Month Lock is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Month Lock deleted successfully'];

        return $this->backTo('admin.periodlock.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?PeriodLock $item = null): array
    {
        return [
            'financialYearOptions' => DB::table('financial_years')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->financial_year_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
        ];
    }

    /** After saving, go back to the page the form was opened from, if it is a page of this admin panel. */
    protected function backTo(string $route)
    {
        $to = (string) request('return_to');

        if (str_starts_with($to, '/admin/') && ! str_contains($to, '//')) {
            return redirect($to);
        }

        return to_route($route);
    }
}
