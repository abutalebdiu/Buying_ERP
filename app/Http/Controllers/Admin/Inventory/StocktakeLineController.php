<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\StocktakeLineRequest;
use App\Models\Inventory\StocktakeLine;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stock Count Lines — made by `php artisan erp:make-crud stocktake_lines --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class StocktakeLineController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Stock Count' => 'stocktake.code',
            'Product' => 'product.code',
            'Lot' => 'lot.code',
            'Bin' => 'bin.code',
            'Counted Qty' => 'counted_qty',
        ];
    }

    public function index(Request $request)
    {
        $query = StocktakeLine::query()
            ->with(['stocktake', 'product', 'lot', 'bin'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Stock Count Line List')) {
            return $file;
        }

        $data['stocktakelines'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.stocktakelines.inc.table', $data)) {
            return $response;
        }

        $data['total'] = StocktakeLine::count();

        return view('admin.inventory.stocktakelines.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.stocktakelines.create', $this->lookups());
    }

    public function store(StocktakeLineRequest $request)
    {
        StocktakeLine::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Stock Count Line successfully added'];

        return $this->backTo('admin.stocktakeline.index')->withNotify($notify);
    }

    public function show(StocktakeLine $stocktakeline)
    {
        $related = [];

        return view('admin.inventory.stocktakelines.show', compact('stocktakeline', 'related'));
    }

    public function edit(StocktakeLine $stocktakeline)
    {
        return view('admin.inventory.stocktakelines.edit', array_merge(compact('stocktakeline'), $this->lookups($stocktakeline)));
    }

    public function update(StocktakeLineRequest $request, StocktakeLine $stocktakeline)
    {
        $stocktakeline->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Stock Count Line successfully updated'];

        return $this->backTo('admin.stocktakeline.index')->withNotify($notify);
    }

    public function destroy(StocktakeLine $stocktakeline)
    {
        try {
            $stocktakeline->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Stock Count Line is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Stock Count Line deleted successfully'];

        return $this->backTo('admin.stocktakeline.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?StocktakeLine $item = null): array
    {
        return [
            'stocktakeOptions' => DB::table('stocktakes')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->stocktake_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
            'productOptions' => DB::table('products')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->product_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'lotOptions' => DB::table('lots')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->lot_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull((select ifnull(code, name) from products where products.id = lots.product_id), \'\'), \' / \', code)) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'binOptions' => DB::table('bins')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->bin_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull((select ifnull(code, name) from warehouses where warehouses.id = bins.warehouse_id), \'\'), \' / \', code, ifnull(concat(\' - \', name), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
