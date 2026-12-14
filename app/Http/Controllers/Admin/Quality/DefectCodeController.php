<?php

namespace App\Http\Controllers\Admin\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Quality\DefectCodeRequest;
use App\Models\Quality\DefectCode;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Defect Codes — made by `php artisan erp:make-crud defect_codes --module=Quality`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class DefectCodeController extends Controller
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
            'Severity' => 'severity',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = DefectCode::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name', 'name_bn']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Defect Code List')) {
            return $file;
        }

        $data['defectcodes'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.quality.defectcodes.inc.table', $data)) {
            return $response;
        }

        $data['total'] = DefectCode::count();

        return view('admin.quality.defectcodes.view', $data);
    }

    public function create()
    {
        return view('admin.quality.defectcodes.create', $this->lookups());
    }

    public function store(DefectCodeRequest $request)
    {
        DefectCode::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Defect Code successfully added'];

        return $this->backTo('admin.defectcode.index')->withNotify($notify);
    }

    public function show(DefectCode $defectcode)
    {
        $related = [];

        return view('admin.quality.defectcodes.show', compact('defectcode', 'related'));
    }

    public function edit(DefectCode $defectcode)
    {
        return view('admin.quality.defectcodes.edit', array_merge(compact('defectcode'), $this->lookups($defectcode)));
    }

    public function update(DefectCodeRequest $request, DefectCode $defectcode)
    {
        $defectcode->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Defect Code successfully updated'];

        return $this->backTo('admin.defectcode.index')->withNotify($notify);
    }

    public function destroy(DefectCode $defectcode)
    {
        try {
            $defectcode->update(['deleted_id' => auth('admin')->id()]);
            $defectcode->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Defect Code is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Defect Code deleted successfully'];

        return $this->backTo('admin.defectcode.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?DefectCode $item = null): array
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
