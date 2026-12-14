<?php

namespace App\Http\Controllers\Admin\Budget;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Budget\BudgetRequest;
use App\Models\Budget\Budget;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Budgets — made by `php artisan erp:make-crud budgets --module=Budget`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BudgetController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Financial Year' => 'financialYear.name',
            'Branch (blank: whole company)' => 'branch.code',
            'Cost Center / Department (blank: all)' => 'costCenter.code',
            'Budget Name' => 'name',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Budget::query()
            ->with(['entryuser:id,name', 'financialYear', 'branch', 'costCenter'])
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Budget List')) {
            return $file;
        }

        $data['budgets'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.budget.budgets.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Budget::count();

        return view('admin.budget.budgets.view', $data);
    }

    public function create()
    {
        return view('admin.budget.budgets.create', $this->lookups());
    }

    public function store(BudgetRequest $request)
    {
        Budget::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Budget successfully added'];

        return $this->backTo('admin.budget.index')->withNotify($notify);
    }

    public function show(Budget $budget)
    {
        $related = [];

        return view('admin.budget.budgets.show', compact('budget', 'related'));
    }

    public function edit(Budget $budget)
    {
        return view('admin.budget.budgets.edit', array_merge(compact('budget'), $this->lookups($budget)));
    }

    public function update(BudgetRequest $request, Budget $budget)
    {
        $budget->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Budget successfully updated'];

        return $this->backTo('admin.budget.index')->withNotify($notify);
    }

    public function destroy(Budget $budget)
    {
        try {
            $budget->update(['deleted_id' => auth('admin')->id()]);
            $budget->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Budget is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Budget deleted successfully'];

        return $this->backTo('admin.budget.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Budget $item = null): array
    {
        return [
            'financialYearOptions' => DB::table('financial_years')
                ->whereIn('status', ['Open'])
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->financial_year_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
            'branchOptions' => DB::table('branches')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->branch_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'costCenterOptions' => DB::table('cost_centers')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->cost_center_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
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
