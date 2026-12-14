<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Costing\CostHeadRequest;
use App\Models\Costing\CostHead;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cost Heads — made by `php artisan erp:make-crud cost_heads --module=Costing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CostHeadController extends Controller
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
            'Group' => 'group',
            'Sort' => 'sort',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CostHead::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name', 'name_bn']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Cost Head List')) {
            return $file;
        }

        $data['costheads'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.costing.costheads.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CostHead::count();

        return view('admin.costing.costheads.view', $data);
    }

    public function create()
    {
        return view('admin.costing.costheads.create', $this->lookups());
    }

    public function store(CostHeadRequest $request)
    {
        CostHead::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Cost Head successfully added'];

        return to_route('admin.costhead.index')->withNotify($notify);
    }

    public function show(CostHead $costhead)
    {
        return view('admin.costing.costheads.show', compact('costhead'));
    }

    public function edit(CostHead $costhead)
    {
        return view('admin.costing.costheads.edit', array_merge(compact('costhead'), $this->lookups($costhead)));
    }

    public function update(CostHeadRequest $request, CostHead $costhead)
    {
        $costhead->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Cost Head successfully updated'];

        return to_route('admin.costhead.index')->withNotify($notify);
    }

    public function destroy(CostHead $costhead)
    {
        try {
            $costhead->update(['deleted_id' => auth('admin')->id()]);
            $costhead->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Cost Head is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Cost Head deleted successfully'];

        return to_route('admin.costhead.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CostHead $item = null): array
    {
        return [

        ];
    }
}
