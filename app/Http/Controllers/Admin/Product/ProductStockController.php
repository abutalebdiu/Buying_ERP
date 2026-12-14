<?php

namespace App\Http\Controllers\Admin\Product;
use Illuminate\Http\Request;

use App\Lib\InventoryValue;
use App\Models\Product\Product;
use App\Http\Controllers\Controller;
use App\Models\Product\ProductStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class ProductStockController extends Controller
{
    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'         => null,
            'Product'    => 'product.name',
            'QTY'        => 'qty',
            'Entry User' => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = ProductStock::query()
            ->with(['product:id,name', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['product.name']);
        // no date column on this table — the range filter is deliberately absent.

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Product Stock List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('qty');
        $data['productstocks'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.orders.productstocks.inc.table', $data)) {
            return $response;
        }

        return view('admin.orders.productstocks.view', $data);
    }


    public function create()
    {
        return view('admin.orders.productstocks.create');
    }

    /**
     * A stock adjustment is its own movement. `products.qty` is the OPENING
     * quantity and must never be written here: the stock figure, FIFO and the
     * journal already count this row, so adding it to the opening as well
     * counted every adjustment twice.
     */
    public function store(Request $request)
    {
        $input = $this->adjustmentInput($request);

        DB::transaction(function () use ($input) {
            $this->assertStayAboveZero([(int) $input['product_id'] => $this->effect($input['status'], $input['qty'])]);

            $row = ProductStock::create($this->withValuation($input) + [
                'stock_id' => 1,
                'entry_id' => auth('admin')->user()->id,
                'type'     => 'settlement',
            ]);

            InventoryValue::pin($row);
        });

        $notify[] = ['success', 'Product Stock successfully Added'];
        return to_route('admin.productstock.index')->withNotify($notify);
    }

    public function show(ProductStock $productstock)
    {
         return view('admin.orders.productstocks.show',compact('productstock'));
    }

    public function edit(ProductStock $productstock)
    {
        if ($productstock->type !== 'settlement') {
            return $this->refuse();
        }

        return view('admin.orders.productstocks.edit',compact('productstock'));
    }

    public function update(Request $request, ProductStock $productstock)
    {
        if ($productstock->type !== 'settlement') {
            return $this->refuse();
        }

        $input = $this->adjustmentInput($request);

        DB::transaction(function () use ($input, $productstock) {
            $current = ProductStock::lockForUpdate()->findOrFail($productstock->id);

            // The row is counted already: take its old effect off, put the new one on.
            $deltas = [];
            $old    = (int) $current->product_id;
            $new    = (int) $input['product_id'];
            $deltas[$old] = ($deltas[$old] ?? 0) - $this->effect($current->status, $current->qty);
            $deltas[$new] = ($deltas[$new] ?? 0) + $this->effect($input['status'], $input['qty']);
            $this->assertStayAboveZero($deltas);

            $current->update($this->withValuation($input, $current) + [
                'edit_id' => auth('admin')->user()->id,
                'edit_at' => now(),
            ]);

            InventoryValue::pin($current->refresh());
        });

        $notify[] = ['success', 'ProductStock successfully Updated'];
        return to_route('admin.productstock.index')->withNotify($notify);
    }

    public function destroy(ProductStock $productstock)
    {
        // A purchase's stock row belongs to its purchase line.
        if ($productstock->type === 'purchase' || $productstock->type === 'sales') {
            return $this->refuse();
        }

        // Removing an adjustment that added goods can leave the stock short.
        $deltas = [(int) $productstock->product_id => -$this->effect($productstock->status, $productstock->qty)];

        try {
            DB::transaction(function () use ($productstock, $deltas) {
                $this->assertStayAboveZero($deltas);
                $productstock->delete();
            });
        } catch (ValidationException $e) {
            $notify[] = ['error', collect($e->errors())->flatten()->first()];
            return back()->withNotify($notify);
        }

        $notify[] = ['success', "Product Stock deleted successfully"];
        return back()->withNotify($notify);
    }

    /** The only fields the adjustment screens may set. */
    private function adjustmentInput(Request $request): array
    {
        return $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'qty'        => 'required|integer|min:1',
            'status'     => 'required|in:Plus,Minus',
            'unit_cost'  => 'nullable|numeric|min:0|max:99999999',
        ]);
    }

    /**
     * Adds the rate and the cost to a validated adjustment (ACC-03), fixed now and never recomputed.
     *
     *  - unit_cost: what was typed, else the default the stock valuation setting names.
     *  - inventory_cost: for goods LEAVING (Minus) what FIFO takes from the layers; for goods ENTERING (Plus) rate x qty,
     *    which is also the cost of the layer the goods make.
     */
    private function withValuation(array $input, ?ProductStock $existing = null): array
    {
        $productId = (int) $input['product_id'];
        $qty       = (float) $input['qty'];
        $except    = $existing ? ['adjustment:' . $existing->id] : null;
        $typed     = $input['unit_cost'] ?? null;
        $rate      = ($typed === null || $typed === '') ? InventoryValue::defaultRate($productId, $qty, $except) : round((float) $typed, 4);

        $input['unit_cost']      = $rate;
        $input['inventory_cost'] = $input['status'] === 'Plus' ? round($qty * $rate, 2) : InventoryValue::takeCost($productId, $qty, $except);

        return $input;
    }

    /** Signed effect of an adjustment on stock. */
    private function effect(?string $status, $qty): float
    {
        return $status === 'Minus' ? -(float) $qty : (float) $qty;
    }

    /**
     * Refuses a change that would take any product's stock below zero.
     * $deltas is [product_id => change in stock]. Only a change that LOWERS
     * stock is judged, so an edit never fails because of a shortage somebody
     * else already left behind. The figure is Product::stockMapFor().
     */
    private function assertStayAboveZero(array $deltas): void
    {
        $lowering = array_filter($deltas, fn ($d) => $d < 0);
        if (!$lowering) {
            return;
        }

        $ids = array_keys($lowering);
        Product::whereIn('id', $ids)->lockForUpdate()->get(['id']);
        $map   = Product::stockMapFor($ids);
        $names = Product::whereIn('id', $ids)->pluck('name', 'id');

        foreach ($lowering as $id => $delta) {
            $onHand = (float) ($map[$id] ?? 0);
            if ($onHand + $delta < 0) {
                throw ValidationException::withMessages([
                    'qty' => 'Only ' . (0 + $onHand) . ' of ' . ($names[$id] ?? ('product #' . $id)) . ' on hand; this would take stock to ' . (0 + ($onHand + $delta)) . '.',
                ]);
            }
        }
    }

    private function refuse()
    {
        $notify[] = ['error', 'This stock entry comes from another document. Change it there.'];
        return to_route('admin.productstock.index')->withNotify($notify);
    }
}
