<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\BinRequest;
use App\Models\Inventory\Bin;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bins — made by `php artisan erp:make-crud bins --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BinController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Warehouse' => 'warehouse.code',
            'Bin Code' => 'code',
            'Bin Name' => 'name',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Bin::query()
            ->with(['entryuser:id,name', 'warehouse'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Bin List')) {
            return $file;
        }

        $data['bins'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.bins.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Bin::count();

        return view('admin.inventory.bins.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.bins.create', $this->lookups());
    }

    public function store(BinRequest $request)
    {
        Bin::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Bin successfully added'];

        return $this->backTo('admin.bin.index')->withNotify($notify);
    }

    public function show(Bin $bin)
    {
        $related = [];

        return view('admin.inventory.bins.show', compact('bin', 'related'));
    }

    public function edit(Bin $bin)
    {
        return view('admin.inventory.bins.edit', array_merge(compact('bin'), $this->lookups($bin)));
    }

    public function update(BinRequest $request, Bin $bin)
    {
        $bin->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Bin successfully updated'];

        return $this->backTo('admin.bin.index')->withNotify($notify);
    }

    public function destroy(Bin $bin)
    {
        try {
            $bin->update(['deleted_id' => auth('admin')->id()]);
            $bin->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Bin is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Bin deleted successfully'];

        return $this->backTo('admin.bin.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Bin $item = null): array
    {
        return [
            'warehouseOptions' => DB::table('warehouses')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->warehouse_id))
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
