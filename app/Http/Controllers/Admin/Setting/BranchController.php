<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\BranchRequest;
use App\Models\Setting\Branch;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Branches — made by `php artisan erp:make-crud branches --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BranchController extends Controller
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
            'Address' => 'address',
            'Phone' => 'phone',
            'Is Head Office' => 'is_head_office',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Branch::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name', 'name_bn', 'phone']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Branch List')) {
            return $file;
        }

        $data['branches'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.branches.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Branch::count();

        return view('admin.setting.branches.view', $data);
    }

    public function create()
    {
        return view('admin.setting.branches.create', $this->lookups());
    }

    public function store(BranchRequest $request)
    {
        Branch::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Branch successfully added'];

        return to_route('admin.branch.index')->withNotify($notify);
    }

    public function show(Branch $branch)
    {
        return view('admin.setting.branches.show', compact('branch'));
    }

    public function edit(Branch $branch)
    {
        return view('admin.setting.branches.edit', array_merge(compact('branch'), $this->lookups($branch)));
    }

    public function update(BranchRequest $request, Branch $branch)
    {
        $branch->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Branch successfully updated'];

        return to_route('admin.branch.index')->withNotify($notify);
    }

    public function destroy(Branch $branch)
    {
        try {
            $branch->update(['deleted_id' => auth('admin')->id()]);
            $branch->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Branch is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Branch deleted successfully'];

        return to_route('admin.branch.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Branch $item = null): array
    {
        return [

        ];
    }
}
