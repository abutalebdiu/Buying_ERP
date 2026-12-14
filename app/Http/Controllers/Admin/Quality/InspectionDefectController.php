<?php

namespace App\Http\Controllers\Admin\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Quality\InspectionDefectRequest;
use App\Models\Quality\InspectionDefect;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Inspection Defects — made by `php artisan erp:make-crud inspection_defects --module=Quality`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class InspectionDefectController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Inspection' => 'inspection.code',
            'Defect' => 'defectCode.code',
            'Severity' => 'severity',
            'Found' => 'qty',
            'Remark' => 'remark',
        ];
    }

    public function index(Request $request)
    {
        $query = InspectionDefect::query()
            ->with(['inspection', 'defectCode'])
            ->latest();

        $this->applySearch($request, $query, ['remark']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Inspection Defect List')) {
            return $file;
        }

        $data['inspectiondefects'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.quality.inspectiondefects.inc.table', $data)) {
            return $response;
        }

        $data['total'] = InspectionDefect::count();

        return view('admin.quality.inspectiondefects.view', $data);
    }

    public function create()
    {
        return view('admin.quality.inspectiondefects.create', $this->lookups());
    }

    public function store(InspectionDefectRequest $request)
    {
        InspectionDefect::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Inspection Defect successfully added'];

        return $this->backTo('admin.inspectiondefect.index')->withNotify($notify);
    }

    public function show(InspectionDefect $inspectiondefect)
    {
        $related = [];

        return view('admin.quality.inspectiondefects.show', compact('inspectiondefect', 'related'));
    }

    public function edit(InspectionDefect $inspectiondefect)
    {
        return view('admin.quality.inspectiondefects.edit', array_merge(compact('inspectiondefect'), $this->lookups($inspectiondefect)));
    }

    public function update(InspectionDefectRequest $request, InspectionDefect $inspectiondefect)
    {
        $inspectiondefect->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Inspection Defect successfully updated'];

        return $this->backTo('admin.inspectiondefect.index')->withNotify($notify);
    }

    public function destroy(InspectionDefect $inspectiondefect)
    {
        try {
            $inspectiondefect->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Inspection Defect is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Inspection Defect deleted successfully'];

        return $this->backTo('admin.inspectiondefect.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?InspectionDefect $item = null): array
    {
        return [
            'inspectionOptions' => DB::table('inspections')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->inspection_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, \' - \', ifnull((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = inspections.order_id), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'defectCodeOptions' => DB::table('defect_codes')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->defect_code_id))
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
