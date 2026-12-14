<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\StockTransferLineRequest;
use App\Models\Inventory\StockTransferLine;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stock Transfer Lines — made by `php artisan erp:make-crud stock_transfer_lines --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class StockTransferLineController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Transfer' => 'stockTransfer.code',
            'Product' => 'product.code',
            'Lot' => 'lot.code',
            'From Bin' => 'bin.code',
            'To Bin' => 'toBin.code',
            'Qty' => 'qty',
        ];
    }

    public function index(Request $request)
    {
        $query = StockTransferLine::query()
            ->with(['stockTransfer', 'product', 'lot', 'bin', 'toBin'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Stock Transfer Line List')) {
            return $file;
        }

        $data['stocktransferlines'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.stocktransferlines.inc.table', $data)) {
            return $response;
        }

        $data['total'] = StockTransferLine::count();

        return view('admin.inventory.stocktransferlines.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.stocktransferlines.create', $this->lookups());
    }

    public function store(StockTransferLineRequest $request)
    {
        StockTransferLine::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Stock Transfer Line successfully added'];

        return $this->backTo('admin.stocktransferline.index')->withNotify($notify);
    }

    public function show(StockTransferLine $stocktransferline)
    {
        $related = [];

        return view('admin.inventory.stocktransferlines.show', compact('stocktransferline', 'related'));
    }

    public function edit(StockTransferLine $stocktransferline)
    {
        return view('admin.inventory.stocktransferlines.edit', array_merge(compact('stocktransferline'), $this->lookups($stocktransferline)));
    }

    public function update(StockTransferLineRequest $request, StockTransferLine $stocktransferline)
    {
        $stocktransferline->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Stock Transfer Line successfully updated'];

        return $this->backTo('admin.stocktransferline.index')->withNotify($notify);
    }

    public function destroy(StockTransferLine $stocktransferline)
    {
        try {
            $stocktransferline->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Stock Transfer Line is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Stock Transfer Line deleted successfully'];

        return $this->backTo('admin.stocktransferline.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?StockTransferLine $item = null): array
    {
        return [
            'stockTransferOptions' => DB::table('stock_transfers')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->stock_transfer_id))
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
            'toBinOptions' => DB::table('bins')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->to_bin_id))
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
