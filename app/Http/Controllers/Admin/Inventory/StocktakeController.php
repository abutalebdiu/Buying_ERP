<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\StocktakeRequest;
use App\Models\Inventory\Stocktake;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stock Counts — made by `php artisan erp:make-crud stocktakes --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class StocktakeController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Warehouse' => 'warehouse.code',
            'Counted On' => 'counted_on',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Stocktake::query()
            ->with(['entryuser:id,name', 'warehouse'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Stock Count List')) {
            return $file;
        }

        $data['stocktakes'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.stocktakes.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Stocktake::count();

        return view('admin.inventory.stocktakes.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.stocktakes.create', $this->lookups());
    }

    public function store(StocktakeRequest $request)
    {
        Stocktake::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Stock Count successfully added'];

        return $this->backTo('admin.stocktake.index')->withNotify($notify);
    }

    public function show(Stocktake $stocktake)
    {
        $related = [
            'stocktake_lines' => \App\Models\Inventory\StocktakeLine::query()->where('stocktake_id', $stocktake->id)->latest('id')->get(),
        ];

        return view('admin.inventory.stocktakes.show', compact('stocktake', 'related'));
    }

    public function edit(Stocktake $stocktake)
    {
        return view('admin.inventory.stocktakes.edit', array_merge(compact('stocktake'), $this->lookups($stocktake)));
    }

    public function update(StocktakeRequest $request, Stocktake $stocktake)
    {
        $stocktake->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Stock Count successfully updated'];

        return $this->backTo('admin.stocktake.index')->withNotify($notify);
    }

    public function destroy(Stocktake $stocktake)
    {
        try {
            $stocktake->update(['deleted_id' => auth('admin')->id()]);
            $stocktake->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Stock Count is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Stock Count deleted successfully'];

        return $this->backTo('admin.stocktake.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Stocktake $item = null): array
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
