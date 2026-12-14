<?php

namespace App\Http\Controllers\Admin\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Quality\AqlPlanRequest;
use App\Models\Quality\AqlPlan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * AQL Plans — made by `php artisan erp:make-crud aql_plans --module=Quality`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class AqlPlanController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Name' => 'name',
            'Inspection Level' => 'inspection_level',
            'Critical AQL' => 'aql_critical',
            'Major AQL' => 'aql_major',
            'Minor AQL' => 'aql_minor',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = AqlPlan::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'AQL Plan List')) {
            return $file;
        }

        $data['aqlplans'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.quality.aqlplans.inc.table', $data)) {
            return $response;
        }

        $data['total'] = AqlPlan::count();

        return view('admin.quality.aqlplans.view', $data);
    }

    public function create()
    {
        return view('admin.quality.aqlplans.create', $this->lookups());
    }

    public function store(AqlPlanRequest $request)
    {
        AqlPlan::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'AQL Plan successfully added'];

        return $this->backTo('admin.aqlplan.index')->withNotify($notify);
    }

    public function show(AqlPlan $aqlplan)
    {
        $related = [];

        return view('admin.quality.aqlplans.show', compact('aqlplan', 'related'));
    }

    public function edit(AqlPlan $aqlplan)
    {
        return view('admin.quality.aqlplans.edit', array_merge(compact('aqlplan'), $this->lookups($aqlplan)));
    }

    public function update(AqlPlanRequest $request, AqlPlan $aqlplan)
    {
        $aqlplan->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'AQL Plan successfully updated'];

        return $this->backTo('admin.aqlplan.index')->withNotify($notify);
    }

    public function destroy(AqlPlan $aqlplan)
    {
        try {
            $aqlplan->update(['deleted_id' => auth('admin')->id()]);
            $aqlplan->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This AQL Plan is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'AQL Plan deleted successfully'];

        return $this->backTo('admin.aqlplan.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?AqlPlan $item = null): array
    {
        return [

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
