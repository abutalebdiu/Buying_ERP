<?php

namespace App\Lib;

use App\Models\Order\OrderDetail;
use App\Models\Order\OrderReturnDetail;
use App\Models\Order\PurchaseDetail;
use App\Models\Order\PurchaseReturnDetail;
use App\Models\Product\Product;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * One product's sales and purchases, for its show page.
 *
 * Sales follow `ProfitLoss::breakdowns()`: a line is worth its share of the
 * invoice without VAT and AIT (so the discount is spread over the lines),
 * deleted invoices do not count, sales are dated by the invoice and returns by
 * the day they were entered. Purchases are the line amounts as bought — the
 * invoice's discount and transport are not spread over them.
 */
class ProductStatistics
{
    private const TOP_CLIENTS = 10;

    private const RECENT = 10;

    public static function build(Product $product): array
    {
        $sales     = self::saleLines($product->id);
        $returns   = self::saleReturnLines($product->id);
        $purchases = self::purchaseLines($product->id);
        $sentBack  = self::purchaseReturnLines($product->id);

        $net  = self::money($sales->sum('amount') - $returns->sum('amount'));
        $cost = self::money($sales->sum('cost') - $returns->sum('cost'));
        $qty  = round($sales->sum('qty') - $returns->sum('qty'), 2);

        $bought       = self::money($purchases->sum('amount') - $sentBack->sum('amount'));
        $boughtQty    = round($purchases->sum('qty') - $sentBack->sum('qty'), 2);
        $stock        = Product::stockMapFor([$product->id])[$product->id] ?? 0;
        $onHand       = InventoryValue::onHand([$product->id])[$product->id] ?? ['value' => 0];

        return [
            'stock'       => round((float) $stock, 2),
            'stock_value' => self::money($onHand['value']),
            'sales' => [
                'qty'        => $qty,
                'amount'     => $net,
                'cost'       => $cost,
                'profit'     => self::money($net - $cost),
                'margin'     => abs($net) > 0.004 ? round(($net - $cost) / $net * 100, 1) : null,
                'invoices'   => $sales->pluck('document_id')->unique()->count(),
                'clients'    => $sales->pluck('party_id')->filter()->unique()->count(),
                'average'    => $sales->sum('qty') > 0 ? self::money($sales->sum('amount') / $sales->sum('qty')) : null,
                'return_qty' => round($returns->sum('qty'), 2),
                'returned'   => self::money($returns->sum('amount')),
                'last'       => $sales->max('date'),
            ],
            'purchases' => [
                'qty'        => $boughtQty,
                'amount'     => $bought,
                'invoices'   => $purchases->pluck('document_id')->unique()->count(),
                'suppliers'  => $purchases->pluck('party_id')->filter()->unique()->count(),
                'average'    => $purchases->sum('qty') > 0 ? self::money($purchases->sum('amount') / $purchases->sum('qty')) : null,
                'return_qty' => round($sentBack->sum('qty'), 2),
                'returned'   => self::money($sentBack->sum('amount')),
                'last'       => $purchases->max('date'),
            ],
            'trend'           => self::trend($sales, $returns, $purchases, $sentBack),
            'clients'         => self::topClients($sales, $returns),
            'recentSales'     => self::recent($sales),
            'recentPurchases' => self::recent($purchases),
        ];
    }

    private static function saleLines(int $productId): Collection
    {
        $lines = OrderDetail::where('product_id', $productId)
            ->whereHas('order', fn ($q) => $q->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'Deleted')))
            ->with('order.orderdetail', 'order.customer')
            ->get();

        return $lines->map(function ($line) {
            $order = $line->order;
            $gross = (float) $order->orderdetail->sum('amount');
            $ratio = $gross > 0 ? ($order->totalamount - $order->vat_amount - $order->ait_amount) / $gross : 0;

            return [
                'document_id' => $order->id,
                'number'      => $order->invoice_no ?: $order->oid,
                'date'        => substr((string) $order->date, 0, 10),
                'party_id'    => $order->customer_id,
                'party'       => $order->customer,
                'qty'         => (float) $line->qty,
                'price'       => (float) $line->price,
                'amount'      => $line->amount * $ratio,
                'cost'        => (float) $line->purchase_total,
            ];
        });
    }

    private static function saleReturnLines(int $productId): Collection
    {
        $lines = OrderReturnDetail::where('product_id', $productId)
            ->with('orderreturn.orderreturndetail')
            ->get()
            ->filter(fn ($line) => $line->orderreturn);

        return $lines->map(function ($line) {
            $return = $line->orderreturn;
            $gross  = (float) $return->orderreturndetail->sum('amount');
            $ratio  = $gross > 0 ? ($return->totalamount - $return->vat_amount - $return->ait_amount) / $gross : 0;

            return [
                'date'     => $return->created_at?->format('Y-m-d'),
                'party_id' => $return->customer_id,
                'qty'      => (float) $line->qty,
                'amount'   => $line->amount * $ratio,
                'cost'     => (float) $line->purchase_total,
            ];
        })->values();
    }

    private static function purchaseLines(int $productId): Collection
    {
        $lines = PurchaseDetail::where('product_id', $productId)
            ->whereHas('purchase', fn ($q) => $q->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'Deleted')))
            ->with('purchase.supplier')
            ->get();

        return $lines->map(fn ($line) => [
            'document_id' => $line->purchase->id,
            'number'      => $line->purchase->reference_invoice_no ?: $line->purchase->pid,
            'date'        => substr((string) $line->purchase->date, 0, 10),
            'party_id'    => $line->purchase->supplier_id,
            'party'       => $line->purchase->supplier,
            'qty'         => (float) $line->qty,
            'price'       => (float) $line->price,
            'amount'      => (float) $line->amount,
        ]);
    }

    private static function purchaseReturnLines(int $productId): Collection
    {
        return PurchaseReturnDetail::where('product_id', $productId)->get()->map(fn ($line) => [
            'date'   => $line->created_at?->format('Y-m-d'),
            'qty'    => (float) $line->qty,
            'amount' => (float) $line->amount,
        ]);
    }

    /** The last twelve months, this one included; amounts are net of returns. */
    private static function trend(Collection $sales, Collection $returns, Collection $purchases, Collection $sentBack): array
    {
        $out = [];

        for ($i = 11; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $key   = $month->format('Y-m');
            $sum   = fn (Collection $lines) => $lines
                ->filter(fn ($l) => str_starts_with((string) $l['date'], $key))
                ->sum('amount');

            $out[] = [
                'label'     => $month->format('M y'),
                'sales'     => self::money($sum($sales) - $sum($returns)),
                'purchases' => self::money($sum($purchases) - $sum($sentBack)),
            ];
        }

        return $out;
    }

    /** All time, ranked by what each client bought after their returns. */
    private static function topClients(Collection $sales, Collection $returns): array
    {
        $back  = $returns->groupBy('party_id');
        $total = $sales->sum('amount') - $returns->sum('amount');

        return $sales->filter(fn ($l) => $l['party'] instanceof User)
            ->groupBy('party_id')
            ->map(function (Collection $lines, $id) use ($back, $total) {
                $returned = $back->get($id, collect());
                $amount   = self::money($lines->sum('amount') - $returned->sum('amount'));

                return [
                    'party'    => $lines->first()['party'],
                    'invoices' => $lines->pluck('document_id')->unique()->count(),
                    'qty'      => round($lines->sum('qty') - $returned->sum('qty'), 2),
                    'amount'   => $amount,
                    'share'    => $total > 0.004 ? round($amount / $total * 100, 1) : null,
                    'last'     => $lines->max('date'),
                ];
            })
            ->sortByDesc('amount')
            ->take(self::TOP_CLIENTS)
            ->values()
            ->all();
    }

    private static function recent(Collection $lines): array
    {
        return $lines->sortByDesc(fn ($l) => [$l['date'], $l['document_id']])
            ->take(self::RECENT)->values()->all();
    }

    private static function money($value): float
    {
        return round((float) $value, 2);
    }
}
