<?php

namespace App\Http\Controllers\Admin\Product;


use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Lib\InventoryValue;
use App\Models\Product\Product;
use App\Models\Product\ProductDamage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductDamageController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'         => null,
            'Product'    => 'product.name',
            'QTY'        => 'qty',
            'Reason'     => 'reason',
            'Entry User' => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = ProductDamage::query()
            ->with(['product:id,name', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['reason', 'product.name']);
        // no date column on this table — the range filter is deliberately absent.

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Product Damage List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('qty');
        $data['productdamages'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.orders.productdamages.inc.table', $data)) {
            return $response;
        }

        return view('admin.orders.productdamages.view', $data);
    }


    public function create()
    {
        return view('admin.orders.productdamages.create');
    }

    public function store(Request $request)
    {
        $this->validateDamage($request);

        DB::transaction(function () use ($request) {
            $this->assertStockFor($request);

            // The rate and the FIFO cost are fixed here, once (ACC-03). Only the fields the form owns are taken from it.
            $row = ProductDamage::create($request->only('product_id', 'qty', 'reason') + $this->valuation($request) + [
                'entry_id'  => auth('admin')->user()->id,
                'status'    => 'Active'
            ]);

            InventoryValue::pin($row);
        });

        $notify[] = ['success', 'Product Damage successfully Added'];
        return to_route('admin.productdamage.index')->withNotify($notify);
    }

    public function show(ProductDamage $productdamage)
    {
         return view('admin.ProductDamage.show',compact('productdamage'));
    }

    public function edit(ProductDamage $productdamage)
    {
        return view('admin.orders.productdamages.edit',compact('productdamage'));
    }

    public function update(Request $request, ProductDamage $productdamage)
    {
        $this->validateDamage($request);

        DB::transaction(function () use ($request, $productdamage) {
            // Lock the row so two edits cannot both read the old quantity.
            $current = ProductDamage::lockForUpdate()->findOrFail($productdamage->id);
            $this->assertStockFor($request, $current);

            $current->update($request->only('product_id', 'qty', 'reason') + $this->valuation($request, $current) + [
                'edit_id'  => auth('admin')->user()->id,
                'edit_at'  => now(),
            ]);

            InventoryValue::pin($current->refresh());
        });

        $notify[] = ['success', 'Product Damage successfully Updated'];
        return to_route('admin.productdamage.index')->withNotify($notify);
    }

    /** A damage is goods leaving stock: a real product and a quantity above zero. */
    private function validateDamage(Request $request): void
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'qty'        => 'required|numeric|gt:0|max:9999999',
            'reason'     => 'nullable|string|max:1000',
            'unit_cost'  => 'nullable|numeric|min:0|max:99999999',
        ]);
    }

    /**
     * The rate per unit and what FIFO takes for it, as they stand now. A typed rate is used as given; a blank one falls
     * back to the setting (FIFO unit cost, or the product's current purchase price). Both are stored on the row and never
     * recomputed. Editing a row asks without counting the row itself.
     */
    private function valuation(Request $request, ?ProductDamage $existing = null): array
    {
        $productId = (int) $request->product_id;
        $qty       = (float) $request->qty;
        $except    = $existing ? ['damage:' . $existing->id] : null;
        $typed     = $request->input('unit_cost');

        return [
            'unit_cost'      => ($typed === null || $typed === '') ? InventoryValue::defaultRate($productId, $qty, $except) : round((float) $typed, 4),
            'inventory_cost' => InventoryValue::takeCost($productId, $qty, $except),
        ];
    }

    /**
     * Refuses a damage larger than the stock on hand. The figure is
     * Product::stockMapFor(), the same one the stock list shows. When editing,
     * the row's own current quantity is already counted in that figure, so it
     * is handed back first (only when it was against the same product).
     */
    private function assertStockFor(Request $request, ?ProductDamage $existing = null): void
    {
        $productId = (int) $request->product_id;
        $product   = Product::lockForUpdate()->findOrFail($productId);
        $onHand    = (float) Product::stockMapFor([$productId])[$productId];

        if ($existing && (int) $existing->product_id === $productId) {
            $onHand += (float) $existing->qty;
        }

        if ((float) $request->qty > $onHand) {
            throw ValidationException::withMessages([
                'qty' => 'Only ' . (0 + $onHand) . ' of ' . $product->name . ' on hand; a damage of ' . (0 + (float) $request->qty) . ' would take stock below zero.',
            ]);
        }
    }

    public function destroy(ProductDamage $productdamage)
    {
        $productdamage->delete();
        $notify[] = ['success', "Product Damage deleted successfully"];
        return back()->withNotify($notify);
    }
}
