<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\HsCodeRequest;
use App\Models\Setting\HsCode;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * HS Codes — made by `php artisan erp:make-crud hs_codes --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class HsCodeController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Description' => 'description',
            'UOM' => 'uom.code',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = HsCode::query()
            ->with(['entryuser:id,name', 'uom'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'description']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'HS Code List')) {
            return $file;
        }

        $data['hscodes'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.hscodes.inc.table', $data)) {
            return $response;
        }

        $data['total'] = HsCode::count();

        return view('admin.setting.hscodes.view', $data);
    }

    public function create()
    {
        return view('admin.setting.hscodes.create', $this->lookups());
    }

    public function store(HsCodeRequest $request)
    {
        HsCode::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'HS Code successfully added'];

        return to_route('admin.hscode.index')->withNotify($notify);
    }

    public function show(HsCode $hscode)
    {
        return view('admin.setting.hscodes.show', compact('hscode'));
    }

    public function edit(HsCode $hscode)
    {
        return view('admin.setting.hscodes.edit', array_merge(compact('hscode'), $this->lookups($hscode)));
    }

    public function update(HsCodeRequest $request, HsCode $hscode)
    {
        $hscode->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'HS Code successfully updated'];

        return to_route('admin.hscode.index')->withNotify($notify);
    }

    public function destroy(HsCode $hscode)
    {
        try {
            $hscode->update(['deleted_id' => auth('admin')->id()]);
            $hscode->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This HS Code is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'HS Code deleted successfully'];

        return to_route('admin.hscode.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?HsCode $item = null): array
    {
        return [
            'uomOptions' => DB::table('uoms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->uom_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
        ];
    }
}
