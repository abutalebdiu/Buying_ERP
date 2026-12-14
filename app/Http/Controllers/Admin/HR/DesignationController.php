<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HR\DesignationRequest;
use App\Models\HR\Designation;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Designations — made by `php artisan erp:make-crud designations --module=HR`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class DesignationController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Name' => 'name',
            'Name (Bangla)' => 'name_bn',
            'Grade' => 'grade',
            'Department' => 'department.name',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Designation::query()
            ->with(['entryuser:id,name', 'department'])
            ->latest();

        $this->applySearch($request, $query, ['name', 'name_bn', 'grade']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Designation List')) {
            return $file;
        }

        $data['designations'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.designations.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Designation::count();

        return view('admin.hr.designations.view', $data);
    }

    public function create()
    {
        return view('admin.hr.designations.create', $this->lookups());
    }

    public function store(DesignationRequest $request)
    {
        Designation::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Designation successfully added'];

        return to_route('admin.designation.index')->withNotify($notify);
    }

    public function show(Designation $designation)
    {
        return view('admin.hr.designations.show', compact('designation'));
    }

    public function edit(Designation $designation)
    {
        return view('admin.hr.designations.edit', array_merge(compact('designation'), $this->lookups($designation)));
    }

    public function update(DesignationRequest $request, Designation $designation)
    {
        $designation->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Designation successfully updated'];

        return to_route('admin.designation.index')->withNotify($notify);
    }

    public function destroy(Designation $designation)
    {
        try {
            $designation->update(['deleted_id' => auth('admin')->id()]);
            $designation->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Designation is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Designation deleted successfully'];

        return to_route('admin.designation.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Designation $item = null): array
    {
        return [
            'departmentOptions' => DB::table('departments')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->department_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
        ];
    }
}
