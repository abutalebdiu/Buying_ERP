<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Product\ProductBrand;
use App\Models\Product\ProductCategory;
use App\Models\Product\ProductDamage;
use App\Models\Product\ProductStock;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/**
 * Stock Adjustment Report: the stock adjustments (Product Stock, Plus or Minus) and the
 * damaged goods written off inside the chosen dates, with what each did to the stock value.
 *
 * It used to print every product's current stock under the heading "Quantity Adjust",
 * limited to products created inside the dates, so it never showed an adjustment at all.
 */
class StockAdjustmentController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function stockadjustment(Request $request)
    {
        [$from, $to] = $this->processByDateRange($request);

        $brandId    = $request->brand_id && $request->brand_id !== 'all' ? $request->brand_id : null;
        $categoryId = $request->category_id && $request->category_id !== 'all' ? $request->category_id : null;

        $onProduct = fn ($q) => $q
            ->when($brandId, fn ($p) => $p->where('product_brand_id', $brandId))
            ->when($categoryId, fn ($p) => $p->where('product_category_id', $categoryId));

        $adjustments = ProductStock::query()
            ->where('type', 'settlement')
            ->whereIn('status', ['Plus', 'Minus'])
            ->whereBetween('created_at', [$from, $to])
            ->whereHas('product', $onProduct)
            ->with('product:id,name,code,uom_id', 'product.uom:id,code', 'entryuser:id,name')
            ->get()
            ->map(fn ($row) => [
                'date'    => $row->created_at,
                'product' => $row->product,
                'kind'    => $row->status === 'Plus' ? 'Added' : 'Removed',
                'qty'     => $row->status === 'Plus' ? (float) $row->qty : -(float) $row->qty,
                'value'   => $row->status === 'Plus' ? (float) $row->inventory_cost : -(float) $row->inventory_cost,
                'note'    => '',
                'by'      => $row->entryuser?->name,
            ]);

        $damages = ProductDamage::query()
            ->where('status', 'Active')
            ->whereBetween('created_at', [$from, $to])
            ->whereHas('product', $onProduct)
            ->with('product:id,name,code,uom_id', 'product.uom:id,code', 'entryuser:id,name')
            ->get()
            ->map(fn ($row) => [
                'date'    => $row->created_at,
                'product' => $row->product,
                'kind'    => 'Damaged',
                'qty'     => -(float) $row->qty,
                'value'   => -(float) $row->inventory_cost,
                'note'    => (string) $row->reason,
                'by'      => $row->entryuser?->name,
            ]);

        $rows = $adjustments->concat($damages)->sortBy(fn ($r) => $r['date']?->timestamp)->values();

        $data = [
            'range_date'     => $from . 'to' . $to,
            'brands'         => ProductBrand::orderBy('name')->get(['id', 'name']),
            'categories'     => ProductCategory::orderBy('name')->get(['id', 'name']),
            'rows'           => $rows,
            'added_value'    => round((float) $rows->where('value', '>', 0)->sum('value'), 2),
            'removed_value'  => round((float) $rows->where('value', '<', 0)->sum('value'), 2),
            'report_title'   => 'Stock Adjustment Report',
            'report_filters' => array_filter([
                'Brand'    => $brandId ? ProductBrand::find($brandId)?->name : null,
                'Category' => $categoryId ? ProductCategory::find($categoryId)?->name : null,
            ]),
        ];

        if ($request->print_type) {
            return $this->print($request, 'stockadjustment', $data);
        }

        return view('report.stockadjustment.index', $data);
    }
}
