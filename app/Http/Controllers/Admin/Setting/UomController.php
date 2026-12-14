<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\UomRequest;
use App\Models\Setting\Uom;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Units of Measure — made by `php artisan erp:make-crud uoms --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class UomController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Base UOM' => 'baseUom.code',
            'Factor' => 'factor',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Uom::query()
            ->with(['entryuser:id,name', 'baseUom'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'UOM List')) {
            return $file;
        }

        $data['uoms'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.uoms.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Uom::count();

        return view('admin.setting.uoms.view', $data);
    }

    public function create()
    {
        return view('admin.setting.uoms.create', $this->lookups());
    }

    public function store(UomRequest $request)
    {
        Uom::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'UOM successfully added'];

        return to_route('admin.uom.index')->withNotify($notify);
    }

    public function show(Uom $uom)
    {
        return view('admin.setting.uoms.show', compact('uom'));
    }

    public function edit(Uom $uom)
    {
        return view('admin.setting.uoms.edit', array_merge(compact('uom'), $this->lookups($uom)));
    }

    public function update(UomRequest $request, Uom $uom)
    {
        $uom->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'UOM successfully updated'];

        return to_route('admin.uom.index')->withNotify($notify);
    }

    public function destroy(Uom $uom)
    {
        try {
            $uom->update(['deleted_id' => auth('admin')->id()]);
            $uom->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This UOM is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'UOM deleted successfully'];

        return to_route('admin.uom.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Uom $item = null): array
    {
        return [
            'baseUomOptions' => DB::table('uoms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->base_uom_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
        ];
    }
}
