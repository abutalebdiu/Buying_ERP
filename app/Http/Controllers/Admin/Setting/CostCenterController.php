<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\CostCenterRequest;
use App\Models\Setting\CostCenter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cost Centers — made by `php artisan erp:make-crud cost_centers --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CostCenterController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Name (Bangla)' => 'name_bn',
            'Branch' => 'branch.code',
            'Parent' => 'parent.code',
            'Department' => 'department.name',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CostCenter::query()
            ->with(['entryuser:id,name', 'branch', 'parent', 'department'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name', 'name_bn']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Cost Center List')) {
            return $file;
        }

        $data['costcenters'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.costcenters.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CostCenter::count();

        return view('admin.setting.costcenters.view', $data);
    }

    public function create()
    {
        return view('admin.setting.costcenters.create', $this->lookups());
    }

    public function store(CostCenterRequest $request)
    {
        CostCenter::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Cost Center successfully added'];

        return to_route('admin.costcenter.index')->withNotify($notify);
    }

    public function show(CostCenter $costcenter)
    {
        return view('admin.setting.costcenters.show', compact('costcenter'));
    }

    public function edit(CostCenter $costcenter)
    {
        return view('admin.setting.costcenters.edit', array_merge(compact('costcenter'), $this->lookups($costcenter)));
    }

    public function update(CostCenterRequest $request, CostCenter $costcenter)
    {
        $costcenter->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Cost Center successfully updated'];

        return to_route('admin.costcenter.index')->withNotify($notify);
    }

    public function destroy(CostCenter $costcenter)
    {
        try {
            $costcenter->update(['deleted_id' => auth('admin')->id()]);
            $costcenter->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Cost Center is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Cost Center deleted successfully'];

        return to_route('admin.costcenter.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CostCenter $item = null): array
    {
        return [
            'branchOptions' => DB::table('branches')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->branch_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'parentOptions' => DB::table('cost_centers')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->parent_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'departmentOptions' => DB::table('departments')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->department_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
        ];
    }
}
