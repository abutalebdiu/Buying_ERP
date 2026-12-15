<?php

namespace App\Lib;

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
        return Site::products()->filter(fn ($p) => self::matches($term, [$p['name'], $p['name_en'], $p['description'], $p['category'], $p['fabrics']]))->count();
    }
}
