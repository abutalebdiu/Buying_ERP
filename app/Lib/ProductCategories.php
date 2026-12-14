<?php

namespace App\Lib;

use App\Models\Setting\Frontend;
use Illuminate\Support\Collection;

/**
 * Parent / child view of the `product_categories` CMS section.
 * Every row is a Frontend element whose data_values holds `title` and `parent_id`.
 */
class ProductCategories
{
    /**
     * Flat list in depth-first order: [id, title, parent_id, depth, logo, description].
     * Rows whose parent is missing (or that sit in a cycle) are treated as roots.
     */
    public static function tree(): Collection
    {
        $rows = Frontend::where('data_keys', 'product_categories.element')->orderBy('id')->get();
        $ids = $rows->pluck('id')->all();

        $byParent = [];
        foreach ($rows as $row) {
            $parent = (int) @$row->data_values->parent_id;
            if ($parent === $row->id || !in_array($parent, $ids, true)) {
                $parent = 0;
            }
            $byParent[$parent][] = $row;
        }

        $out = collect();
        $seen = [];
        $walk = function (int $parent, int $depth) use (&$walk, &$byParent, &$out, &$seen) {
            foreach ($byParent[$parent] ?? [] as $row) {
                if (isset($seen[$row->id])) {
                    continue;
                }
                $seen[$row->id] = true;
                $out->push([
                    'id' => $row->id,
                    'title' => (string) @$row->data_values->title,
                    'parent_id' => $parent,
                    'depth' => $depth,
                    'logo' => @$row->data_values->logo,
                    'description' => (string) @$row->data_values->description,
                ]);
                $walk($row->id, $depth + 1);
            }
        };
        $walk(0, 0);

        // anything left over (cycle) is appended as a root so it is never lost
        foreach ($rows as $row) {
            if (!isset($seen[$row->id])) {
                $out->push(['id' => $row->id, 'title' => (string) @$row->data_values->title, 'parent_id' => 0, 'depth' => 0, 'logo' => @$row->data_values->logo, 'description' => '']);
            }
        }

        return $out;
    }

    /** The category id plus the ids of every category below it. */
    public static function withDescendants(int $id, ?Collection $tree = null): array
    {
        $tree ??= static::tree();
        $result = [$id];
        $queue = [$id];
        while ($queue) {
            $current = array_shift($queue);
            foreach ($tree->where('parent_id', $current) as $child) {
                if (!in_array($child['id'], $result, true)) {
                    $result[] = $child['id'];
                    $queue[] = $child['id'];
                }
            }
        }

        return $result;
    }

    /** "Parent > Child" path for one category id. */
    public static function path(int $id, ?Collection $tree = null): string
    {
        $tree ??= static::tree();
        $names = [];
        $guard = 0;
        while ($id && ($node = $tree->firstWhere('id', $id)) && $guard++ < 20) {
            array_unshift($names, $node['title']);
            $id = $node['parent_id'];
        }

        return implode(' › ', $names);
    }
}
