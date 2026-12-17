<?php

namespace App\Lib;

use App\Models\Product\Product;

/** The line items a document form starts with. */
class DocumentFormData
{
    /**
     * @param  iterable    $lines       saved detail rows (empty for a new document)
     * @param  array|null  $old         `items` input from a failed submit, which wins
     * @param  string      $noteColumn  order_details keeps the item note in `remarks`
     */
    public static function items(iterable $lines, ?array $old, string $noteColumn = 'note'): array
    {
        $lines = collect($lines);

        // How much of each saved order line has already come back.
        $returned = $lines->mapWithKeys(fn ($line) => [
            $line->product_id => $line->relationLoaded('orderreturndetail') ? (float) $line->orderreturndetail->sum('qty') : 0,
        ]);

        if ($old === null) {
            return $lines->map(fn ($line) => [
                'product_id'     => $line->product_id,
                'name'           => self::name($line->product, $line->product_id),
                'purchase_price' => (float) $line->purchase_price,
                'price'          => (float) $line->price,
                'qty'            => (float) $line->qty,
                'note'           => $line->{$noteColumn},
                'returned'       => $returned[$line->product_id ?? ''] ?? 0,
            ])->values()->all();
        }

        $products = Product::whereIn('id', array_filter(array_column($old, 'product_id')))->get()->keyBy('id');
        $saved    = $lines->keyBy('product_id');

        return collect($old)->map(function ($row) use ($products, $saved, $returned) {
            $id      = $row['product_id'] ?? null;
            $product = $products->get($id);

            return [
                'product_id'     => $id,
                'name'           => self::name($product, $id),
                'purchase_price' => (float) ($saved->get($id)->purchase_price ?? $product->purchase_price ?? 0),
                'price'          => $row['price'] ?? 0,
                'qty'            => $row['qty'] ?? 1,
                'note'           => $row['note'] ?? '',
                'returned'       => $returned[$id] ?? 0,
            ];
        })->values()->all();
    }

    private static function name(?Product $product, $id): string
    {
        if (!$product) {
            return 'Product #' . $id;
        }

        return $product->code ? "{$product->name} ({$product->code})" : $product->name;
    }
}
