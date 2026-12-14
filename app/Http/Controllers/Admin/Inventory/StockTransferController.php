<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\StockTransferRequest;
use App\Models\Inventory\StockTransfer;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stock Transfers — made by `php artisan erp:make-crud stock_transfers --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class StockTransferController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'From Warehouse' => 'fromWarehouse.code',
            'To Warehouse' => 'toWarehouse.code',
            'Transfer Date' => 'transfer_on',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = StockTransfer::query()
            ->with(['entryuser:id,name', 'fromWarehouse', 'toWarehouse'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Stock Transfer List')) {
            return $file;
        }

        $data['stocktransfers'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.stocktransfers.inc.table', $data)) {
            return $response;
        }

        $data['total'] = StockTransfer::count();

        return view('admin.inventory.stocktransfers.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.stocktransfers.create', $this->lookups());
    }

    public function store(StockTransferRequest $request)
    {
        StockTransfer::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Stock Transfer successfully added'];

        return $this->backTo('admin.stocktransfer.index')->withNotify($notify);
    }

    public function show(StockTransfer $stocktransfer)
    {
        $related = [
            'stock_transfer_lines' => \App\Models\Inventory\StockTransferLine::query()->where('stock_transfer_id', $stocktransfer->id)->latest('id')->get(),
        ];

        return view('admin.inventory.stocktransfers.show', compact('stocktransfer', 'related'));
    }

    public function edit(StockTransfer $stocktransfer)
    {
        return view('admin.inventory.stocktransfers.edit', array_merge(compact('stocktransfer'), $this->lookups($stocktransfer)));
    }

    public function update(StockTransferRequest $request, StockTransfer $stocktransfer)
    {
        $stocktransfer->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Stock Transfer successfully updated'];

        return $this->backTo('admin.stocktransfer.index')->withNotify($notify);
    }

    public function destroy(StockTransfer $stocktransfer)
    {
        try {
            $stocktransfer->update(['deleted_id' => auth('admin')->id()]);
            $stocktransfer->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Stock Transfer is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Stock Transfer deleted successfully'];

        return $this->backTo('admin.stocktransfer.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?StockTransfer $item = null): array
    {
        return [
            'fromWarehouseOptions' => DB::table('warehouses')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->from_warehouse_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'toWarehouseOptions' => DB::table('warehouses')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->to_warehouse_id))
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
