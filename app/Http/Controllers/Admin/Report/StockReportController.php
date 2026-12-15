<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\InventoryValue;
use App\Models\Product\Product;
use App\Models\Product\ProductBrand;
use App\Models\Product\ProductCategory;
use Illuminate\Http\Request;
use App\Traits\ProcessByDate;
use App\Traits\PrintTrait;

/**
 * Stock Report: every product's quantity and value on hand on the report's end date.
 *
 * It used to list only the products CREATED inside the chosen dates, show the
 * stock of today whatever the dates, and add up the unit prices in its total row.
 * Now the quantity and value come from InventoryValue (FIFO, as on the end date),
 * the same figures the Inventory Valuation report and the books use, and the
 * totals add up value only.
 */
class StockReportController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function stockreport(Request $request)
    {
        [$from, $to] = $this->processByDateRange($request);
        $asOf = substr($to, 0, 10);

        $products = Product::query()
            ->where('status', 'Active')
            ->when($request->brand_id && $request->brand_id !== 'all', fn ($q) => $q->where('product_brand_id', $request->brand_id))
            ->when($request->category_id && $request->category_id !== 'all', fn ($q) => $q->where('product_category_id', $request->category_id))
            ->with('brand:id,name', 'category:id,name', 'uom:id,code')
            ->orderBy('name')
            ->get();

        $valued = InventoryValue::onHand($products->pluck('id')->all(), $asOf);

        $rows = $products->map(fn ($product) => [
            'product' => $product,
            'qty'     => (float) ($valued[$product->id]['qty'] ?? 0),
            'unit'    => ($q = (float) ($valued[$product->id]['qty'] ?? 0)) > 0 ? (float) ($valued[$product->id]['value'] ?? 0) / $q : 0.0,
            'value'   => (float) ($valued[$product->id]['value'] ?? 0),
        ])->filter(fn ($row) => $request->boolean('show_zero') || abs($row['qty']) > 0.0001)->values();

        $brand    = $request->brand_id && $request->brand_id !== 'all' ? ProductBrand::find($request->brand_id)?->name : null;
        $category = $request->category_id && $request->category_id !== 'all' ? ProductCategory::find($request->category_id)?->name : null;

        $data = [
            'range_date'     => $asOf . 'to' . $asOf,
            'as_of'          => $asOf,
            'brands'         => ProductBrand::orderBy('name')->get(['id', 'name']),
            'categories'     => ProductCategory::orderBy('name')->get(['id', 'name']),
            'rows'           => $rows,
            'total_value'    => round((float) $rows->sum('value'), 2),
            'report_title'   => 'Stock Report',
            'report_filters' => array_filter([
                'Brand'    => $brand,
                'Category' => $category,
            ]),
        ];

        if ($request->print_type) {
            return $this->print($request, 'stock', $data);
        }

        return view('report.stockreport.index', $data);
    }
}
