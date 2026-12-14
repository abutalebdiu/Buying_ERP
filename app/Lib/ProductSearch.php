<?php

namespace App\Lib;

use App\Models\Setting\Frontend;
use Illuminate\Support\Str;

/**
 * What it means for a website product to match a search: every word appears in
 * its name, description, type, categories or origin.
 */
class ProductSearch
{
    public static function matches(string $term, array $fields): bool
    {
        $haystack = Str::lower(implode(' ', $fields));
        $words = preg_split('/\s+/u', Str::lower(trim($term)), -1, PREG_SPLIT_NO_EMPTY);

        return collect($words)->every(fn ($word) => Str::contains($haystack, $word));
    }

    /** How many products a term finds. */
    public static function count(string $term): int
    {
        $titles = Frontend::whereIn('data_keys', ['product_categories.element', 'product_origins.element'])->get()
            ->mapWithKeys(fn ($row) => [$row->id => (string) @$row->data_values->title]);

        return Frontend::where('data_keys', 'products.element')->get()->filter(function ($row) use ($term, $titles) {
            $data = $row->data_values;
            $related = array_merge((array) (@$data->category_ids ?? []), [@$data->origin_id]);

            return self::matches($term, array_merge([
                (string) (@$data->name ?: @$data->title),
                strip_tags((string) (@$data->description ?: @$data->content)),
                (string) @$data->product_type,
            ], array_map(fn ($id) => (string) ($titles[(int) $id] ?? ''), $related)));
        })->count();
    }
}
