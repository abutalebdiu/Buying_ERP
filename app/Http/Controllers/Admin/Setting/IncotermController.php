<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\IncotermRequest;
use App\Models\Setting\Incoterm;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Incoterms — made by `php artisan erp:make-crud incoterms --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class IncotermController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Version' => 'version',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Incoterm::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name', 'version']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Incoterm List')) {
            return $file;
        }

        $data['incoterms'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.incoterms.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Incoterm::count();

        return view('admin.setting.incoterms.view', $data);
    }

    public function create()
    {
        return view('admin.setting.incoterms.create', $this->lookups());
    }

    public function store(IncotermRequest $request)
    {
        Incoterm::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Incoterm successfully added'];

        return to_route('admin.incoterm.index')->withNotify($notify);
    }

    public function show(Incoterm $incoterm)
    {
        return view('admin.setting.incoterms.show', compact('incoterm'));
    }

    public function edit(Incoterm $incoterm)
    {
        return view('admin.setting.incoterms.edit', array_merge(compact('incoterm'), $this->lookups($incoterm)));
    }

    public function update(IncotermRequest $request, Incoterm $incoterm)
    {
        $incoterm->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Incoterm successfully updated'];

        return to_route('admin.incoterm.index')->withNotify($notify);
    }

    public function destroy(Incoterm $incoterm)
    {
        try {
            $incoterm->update(['deleted_id' => auth('admin')->id()]);
            $incoterm->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Incoterm is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Incoterm deleted successfully'];

        return to_route('admin.incoterm.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Incoterm $item = null): array
    {
        return [

        ];
    }
}
