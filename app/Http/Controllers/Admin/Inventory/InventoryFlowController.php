<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Models\Inventory\Grn;
use App\Models\Inventory\Reservation;
use App\Models\Inventory\Stocktake;
use App\Models\Inventory\StockTransfer;
use App\Models\Warehouse\Warehouse;
use App\Support\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inventory & warehouse (design 7.8): posting a GRN, transfer or count writes the stock movements;
 * a posted GRN can be cancelled (its goods go out again) while they are still there; a reservation
 * holds free stock for an order until it is released. Plus the stock pages: stock on hand, the
 * movement ledger and one warehouse's page.
 */
class InventoryFlowController extends Controller
{
    protected function run(callable $step, string|\Closure $ok, $record, array $after)
    {
        try {
            $result = $step();
        } catch (ValidationException $e) {
            return back()->withNotify([['error', collect($e->errors())->flatten()->first()]]);
        }
        Audit::record('updated', $record, ['stage' => $record->stage ?? null], $after);

        return back()->withNotify([['success', $ok instanceof \Closure ? $ok($result) : $ok]]);
    }

    public function postGrn(Grn $grn)
    {
        return $this->run(fn () => Inventory::postGrn($grn->id), __('GRN :code posted: the goods are in stock.', ['code' => $grn->code]), $grn, ['stage' => 'posted']);
    }

    public function cancelGrn(Request $request, Grn $grn)
    {
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'min:10', 'max:500']], [], ['cancel_reason' => __('reason')]);

        return $this->run(fn () => Inventory::cancelGrn($grn->id, $data['cancel_reason']), __('GRN :code cancelled: its goods are out of stock again.', ['code' => $grn->code]), $grn, ['stage' => 'cancelled', 'reason' => $data['cancel_reason']]);
    }

    public function postTransfer(StockTransfer $stocktransfer)
    {
        return $this->run(fn () => Inventory::postTransfer($stocktransfer->id), __('Transfer :code posted: the goods moved.', ['code' => $stocktransfer->code]), $stocktransfer, ['stage' => 'posted']);
    }

    public function fillStocktake(Stocktake $stocktake)
    {
        return $this->run(fn () => Inventory::fillStocktake($stocktake->id), fn ($n) => $n
            ? __(':n lines added from the system. Type the counted qty on each.', ['n' => $n])
            : __('Every item the system holds here is already on the count.'), $stocktake, ['filled' => true]);
    }

    public function postStocktake(Stocktake $stocktake)
    {
        return $this->run(fn () => Inventory::postStocktake($stocktake->id), fn ($r) => __('Count :code posted: :plus lines added to stock, :minus taken out.', ['code' => $stocktake->code, 'plus' => $r[0], 'minus' => $r[1]]), $stocktake, ['stage' => 'posted']);
    }

    public function releaseReservation(Reservation $reservation)
    {
        if ($reservation->released_at) {
            return back()->withNotify([['info', __('This reservation is already released.')]]);
        }
        DB::table('reservations')->where('id', $reservation->id)->update(['released_at' => now(), 'released_by' => auth('admin')->id(), 'updated_at' => now()]);
        Audit::record('updated', $reservation, ['released_at' => null], ['released_at' => now()->toDateTimeString()]);

        return back()->withNotify([['success', __('Reservation released: the stock is free again.')]]);
    }

    /** Stock on hand by warehouse, product, lot and bin, with what is reserved and what is free. */
    public function stock(Request $request)
    {
        $q = DB::table('stock_movements as m')->whereNull('m.deleted_at')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->join('warehouses as w', 'w.id', '=', 'm.warehouse_id')
            ->leftJoin('lots as l', 'l.id', '=', 'm.lot_id')
            ->leftJoin('bins as b', 'b.id', '=', 'm.bin_id')
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('m.warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('p.name', 'like', '%' . $request->search . '%')->orWhere('p.code', 'like', '%' . $request->search . '%')->orWhere('l.code', 'like', '%' . $request->search . '%')))
            ->groupBy('m.product_id', 'm.warehouse_id', 'm.lot_id', 'm.bin_id', 'p.name', 'p.code', 'w.name', 'w.code', 'l.code', 'l.expires_on', 'b.code')
            ->selectRaw("m.product_id, m.warehouse_id, p.name as product, p.code as product_code, w.name as warehouse, w.code as warehouse_code, l.code as lot, l.expires_on, b.code as bin,
                sum(case when m.direction = 'in' then m.qty else -m.qty end) as qty,
                sum(case when m.direction = 'in' then m.qty * m.unit_cost else 0 end) / nullif(sum(case when m.direction = 'in' then m.qty else 0 end), 0) as avg_cost")
            ->havingRaw('qty <> 0')
            ->orderBy('w.name')->orderBy('p.name')->orderBy('l.code');
        $rows = $q->get();
        $reserved = DB::table('reservations')->whereNull('deleted_at')->whereNull('released_at')
            ->groupBy('product_id', 'warehouse_id')->selectRaw('product_id, warehouse_id, sum(qty) as q')->get()
            ->mapWithKeys(fn ($r) => [$r->product_id . '|' . $r->warehouse_id => (float) $r->q]);

        return view('admin.inventory.stock', [
            'rows' => $rows,
            'reserved' => $reserved,
            'warehouses' => DB::table('warehouses')->whereNull('deleted_at')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** Every stock movement, newest first, with where it came from. */
    public function movements(Request $request)
    {
        $rows = DB::table('stock_movements as m')->whereNull('m.deleted_at')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->join('warehouses as w', 'w.id', '=', 'm.warehouse_id')
            ->leftJoin('lots as l', 'l.id', '=', 'm.lot_id')
            ->leftJoin('bins as b', 'b.id', '=', 'm.bin_id')
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('m.warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('product_id'), fn ($q) => $q->where('m.product_id', $request->integer('product_id')))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('p.name', 'like', '%' . $request->search . '%')->orWhere('l.code', 'like', '%' . $request->search . '%')))
            ->orderByDesc('m.moved_on')->orderByDesc('m.id')
            ->select('m.*', 'p.name as product', 'w.name as warehouse', 'l.code as lot', 'b.code as bin')
            ->paginate(50)->withQueryString();
        $codes = [];
        foreach (['grn' => 'grns', 'stock_transfer' => 'stock_transfers', 'stocktake' => 'stocktakes'] as $type => $table) {
            $ids = $rows->where('source_type', $type)->pluck('source_id')->unique();
            $codes[$type] = $ids->isEmpty() ? collect() : DB::table($table)->whereIn('id', $ids)->pluck('code', 'id');
        }

        return view('admin.inventory.movements', [
            'rows' => $rows, 'codes' => $codes,
            'warehouses' => DB::table('warehouses')->whereNull('deleted_at')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** One warehouse: its bins, what it holds and its latest movements. */
    public function warehouse(Warehouse $warehouse)
    {
        $stock = DB::table('stock_movements as m')->whereNull('m.deleted_at')->where('m.warehouse_id', $warehouse->id)
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->groupBy('m.product_id', 'p.name', 'p.code')
            ->selectRaw("m.product_id, p.name as product, p.code, sum(case when m.direction = 'in' then m.qty else -m.qty end) as qty")
            ->havingRaw('qty <> 0')->orderBy('p.name')->get();
        $bins = DB::table('bins')->whereNull('deleted_at')->where('warehouse_id', $warehouse->id)->orderBy('code')->get();
        $binQty = DB::table('stock_movements')->whereNull('deleted_at')->where('warehouse_id', $warehouse->id)->whereNotNull('bin_id')
            ->groupBy('bin_id')->selectRaw("bin_id, sum(case when direction = 'in' then qty else -qty end) as q")->pluck('q', 'bin_id');
        $reserved = DB::table('reservations')->whereNull('deleted_at')->whereNull('released_at')->where('warehouse_id', $warehouse->id)
            ->groupBy('product_id')->selectRaw('product_id, sum(qty) as q')->pluck('q', 'product_id');
        $open = [
            'grns' => DB::table('grns')->whereNull('deleted_at')->where('warehouse_id', $warehouse->id)->where('stage', 'draft')->count(),
            'transfers' => DB::table('stock_transfers')->whereNull('deleted_at')->where('stage', 'draft')
                ->where(fn ($q) => $q->where('from_warehouse_id', $warehouse->id)->orWhere('to_warehouse_id', $warehouse->id))->count(),
            'counts' => DB::table('stocktakes')->whereNull('deleted_at')->where('warehouse_id', $warehouse->id)->where('stage', 'draft')->count(),
        ];
        $last = DB::table('stock_movements as m')->whereNull('m.deleted_at')->where('m.warehouse_id', $warehouse->id)
            ->join('products as p', 'p.id', '=', 'm.product_id')->orderByDesc('m.id')->limit(10)
            ->get(['m.*', 'p.name as product']);

        return view('admin.inventory.warehouse', compact('warehouse', 'stock', 'bins', 'binQty', 'reserved', 'open', 'last'));
    }
}
