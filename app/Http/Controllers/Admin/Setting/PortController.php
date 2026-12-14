<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\PortRequest;
use App\Models\Setting\Port;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ports — made by `php artisan erp:make-crud ports --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PortController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Country' => 'country.name',
            'Type' => 'type',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Port::query()
            ->with(['entryuser:id,name', 'country'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Port List')) {
            return $file;
        }

        $data['ports'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.ports.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Port::count();

        return view('admin.setting.ports.view', $data);
    }

    public function create()
    {
        return view('admin.setting.ports.create', $this->lookups());
    }

    public function store(PortRequest $request)
    {
        Port::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Port successfully added'];

        return to_route('admin.port.index')->withNotify($notify);
    }

    public function show(Port $port)
    {
        return view('admin.setting.ports.show', compact('port'));
    }

    public function edit(Port $port)
    {
        return view('admin.setting.ports.edit', array_merge(compact('port'), $this->lookups($port)));
    }

    public function update(PortRequest $request, Port $port)
    {
        $port->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Port successfully updated'];

        return to_route('admin.port.index')->withNotify($notify);
    }

    public function destroy(Port $port)
    {
        try {
            $port->update(['deleted_id' => auth('admin')->id()]);
            $port->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Port is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Port deleted successfully'];

        return to_route('admin.port.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Port $item = null): array
    {
        return [
            'countryOptions' => DB::table('countries')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->country_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
        ];
    }
}
