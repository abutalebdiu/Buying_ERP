<?php

namespace App\Lib;

use App\Models\Order\Order;
use App\Models\Order\OrderDetail;
use App\Models\Order\PurchaseDetail;
use App\Models\Product\ProductBrand;
use App\Models\Product\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The lines behind the Product Purchase and Product Sales reports: one row per product line
 * of every live purchase (or sale) dated inside the period, or one row per product with
 * "By product".
 *
 * These reports used to show one row per document with the LAST line's product and price
 * next to the quantity of ALL its lines, so a two-product purchase read as one product.
 * Sales follow Order::countedAsSales(): under the export flow buyer orders are not sales.
 */
class ProductLineReport
{
    public static function build(string $side, string $from, string $to, Request $request): array
    {
        $brandId    = $request->brand_id && $request->brand_id !== 'all' ? $request->brand_id : null;
        $categoryId = $request->category_id && $request->category_id !== 'all' ? $request->category_id : null;
        $refNo      = trim((string) $request->ref_no);
        $byProduct  = $request->view === 'product';

        $live = fn ($q) => $q->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'Deleted'));
        $onProduct = fn ($q) => $q
            ->when($brandId, fn ($p) => $p->where('product_brand_id', $brandId))
            ->when($categoryId, fn ($p) => $p->where('product_category_id', $categoryId));
        $inPeriod = fn ($q) => $q->whereBetween(\DB::raw('COALESCE(`date`, `created_at`)'), [$from, $to]);

        if ($side === 'purchase') {
            $lines = PurchaseDetail::query()
                ->whereHas('purchase', fn ($q) => $live($inPeriod($q))->when($refNo !== '', fn ($w) => $w->where('pid', 'like', '%' . $refNo . '%')))
                ->whereHas('product', $onProduct)
                ->with('purchase:id,pid,date,created_at,supplier_id', 'purchase.supplier:id,name', 'product:id,name,code,product_brand_id,product_category_id,uom_id', 'product.brand:id,name', 'product.category:id,name', 'product.uom:id,code')
                ->get()
                ->map(fn ($l) => [
                    'date'    => $l->purchase?->date ?: $l->purchase?->created_at?->format('Y-m-d'),
                    'ref'     => $l->purchase?->pid,
                    'party'   => $l->purchase?->supplier?->name,
                    'product' => $l->product,
                    'qty'     => (float) $l->qty,
                    'price'   => (float) $l->price,
                    'amount'  => (float) ($l->amount ?: $l->qty * $l->price),
                ]);
        } else {
            $lines = OrderDetail::query()
                ->whereHas('order', fn ($q) => $live($inPeriod($q->countedAsSales()))->when($refNo !== '', fn ($w) => $w->where('oid', 'like', '%' . $refNo . '%')))
                ->whereHas('product', $onProduct)
                ->with('order:id,oid,date,created_at,customer_id', 'order.customer:id,name', 'product:id,name,code,product_brand_id,product_category_id,uom_id', 'product.brand:id,name', 'product.category:id,name', 'product.uom:id,code')
                ->get()
                ->map(fn ($l) => [
                    'date'    => $l->order?->date ?: $l->order?->created_at?->format('Y-m-d'),
                    'ref'     => $l->order?->oid,
                    'party'   => $l->order?->customer?->name,
                    'product' => $l->product,
                    'qty'     => (float) $l->qty,
                    'price'   => (float) $l->price,
                    'amount'  => (float) ($l->amount ?: $l->qty * $l->price),
                ]);
        }

        $lines = $lines->sortBy(fn ($l) => [$l['date'], $l['ref']])->values();

        $rows = $byProduct ? self::byProduct($lines) : $lines;

        return [
            'range_date'     => $from . 'to' . $to,
            'brands'         => ProductBrand::orderBy('name')->get(['id', 'name']),
            'categories'     => ProductCategory::orderBy('name')->get(['id', 'name']),
            'rows'           => $rows,
            'by_product'     => $byProduct,
            'side'           => $side,
            'total_amount'   => round((float) $lines->sum('amount'), 2),
            'ordersAreSales' => \App\Support\Finance::ordersPostSales(),
            'report_filters' => array_filter([
                'Brand'     => $brandId ? ProductBrand::find($brandId)?->name : null,
                'Category'  => $categoryId ? ProductCategory::find($categoryId)?->name : null,
                'Reference' => $refNo !== '' ? $refNo : null,
                'View'      => $byProduct ? 'By product' : null,
            ]),
        ];
    }

    /** One row per product: quantity, amount and the average price paid or charged. */
    private static function byProduct(Collection $lines): Collection
    {
        return $lines->groupBy(fn ($l) => $l['product']?->id)->map(function ($group) {
            $qty    = (float) $group->sum('qty');
            $amount = (float) $group->sum('amount');

            return [
                'product' => $group->first()['product'],
                'docs'    => $group->pluck('ref')->unique()->count(),
                'qty'     => $qty,
                'price'   => $qty != 0.0 ? $amount / $qty : 0.0,
                'amount'  => $amount,
            ];
        })->sortBy(fn ($r) => $r['product']?->name)->values();
    }
}
