<?php

namespace App\Http\Controllers\Admin\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Quality\CapaRequest;
use App\Models\Quality\Capa;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CAPAs — made by `php artisan erp:make-crud capas --module=Quality`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CapaController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Inspection' => 'inspection.code',
            'Root Cause' => 'root_cause',
            'Corrective Action' => 'action',
            'Responsible' => 'owner.emp_id',
            'Due On' => 'due_on',
            'Closed On' => 'closed_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Capa::query()
            ->with(['entryuser:id,name', 'inspection', 'owner'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'CAPA List')) {
            return $file;
        }

        $data['capas'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.quality.capas.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Capa::count();

        return view('admin.quality.capas.view', $data);
    }

    public function create()
    {
        return view('admin.quality.capas.create', $this->lookups());
    }

    public function store(CapaRequest $request)
    {
        Capa::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'CAPA successfully added'];

        return $this->backTo('admin.capa.index')->withNotify($notify);
    }

    public function show(Capa $capa)
    {
        $related = [];

        return view('admin.quality.capas.show', compact('capa', 'related'));
    }

    public function edit(Capa $capa)
    {
        return view('admin.quality.capas.edit', array_merge(compact('capa'), $this->lookups($capa)));
    }

    public function update(CapaRequest $request, Capa $capa)
    {
        $capa->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'CAPA successfully updated'];

        return $this->backTo('admin.capa.index')->withNotify($notify);
    }

    public function destroy(Capa $capa)
    {
        try {
            $capa->update(['deleted_id' => auth('admin')->id()]);
            $capa->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This CAPA is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'CAPA deleted successfully'];

        return $this->backTo('admin.capa.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Capa $item = null): array
    {
        return [
            'inspectionOptions' => DB::table('inspections')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->inspection_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, \' - \', ifnull((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = inspections.order_id), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'ownerOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->owner_id))
                ->orderBy('emp_id')->get(['id', 'emp_id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->emp_id, $r->name])->filter()->implode(' - ')]),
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
