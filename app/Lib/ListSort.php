<?php

namespace App\Lib;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

/**
 * Click-to-sort for the ajax lists (UX-01).
 *
 * One place decides three things, and nothing from the request ever reaches SQL:
 *
 *  1. WHICH columns may be sorted (`resolve()`): the controller's own `exportColumns()` labels whose spec names a
 *     real column of the model's table, or a `belongsTo` relation's column ("category.name", sorted through a
 *     correlated sub-select); plus whatever the controller adds or removes in `sortableColumns()` (label => spec,
 *     `false` removes one). Everything else (closures, accessors, hasMany) is simply not sortable.
 *  2. WHETHER a request asks for one (`ListSort::pick()`): `?sort=` must be one of those keys, byte for byte;
 *     `?dir=` is `desc` or else `asc`. Anything else is ignored and the listing keeps its own order.
 *  3. HOW a header looks (`headers()`): the rendered table's <th> whose text equals a sortable label becomes a
 *     <button class="ts-btn"> with `aria-sort`. No blade has to be edited; assets/admin/js/table-sort.js only
 *     answers the click.
 */
class ListSort
{
    /** @var array<string, string[]> columns of a table, read once per process */
    private static array $columns = [];

    /**
     * @param  Builder|\Illuminate\Database\Query\Builder  $query
     * @param  array<string, mixed>  $specs  label => spec (string) or false
     * @return array<string, array{label: string, kind: string, column: string, relation?: string}>  keyed by spec
     */
    public static function resolve($query, array $specs): array
    {
        if (! $query instanceof Builder) {
            return [];
        }

        $model = $query->getModel();
        $table = $model->getTable();
        $map   = [];

        foreach ($specs as $label => $spec) {
            if (! is_string($spec) || $spec === '' || isset($map[$spec])) {
                continue;
            }

            if (! str_contains($spec, '.')) {
                if (self::hasColumn($table, $spec)) {
                    $map[$spec] = ['label' => (string) $label, 'kind' => 'column', 'column' => $spec];
                }
                continue;
            }

            [$relation, $column] = array_pad(explode('.', $spec, 2), 2, '');

            if (str_contains($column, '.') || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $relation)
                || ! method_exists($model, $relation)) {
                continue;
            }

            try {
                $rel = $model->{$relation}();
            } catch (\Throwable $e) {
                continue;
            }

            if ($rel instanceof BelongsTo && self::hasColumn($rel->getRelated()->getTable(), $column)) {
                $map[$spec] = ['label' => (string) $label, 'kind' => 'belongs', 'column' => $column, 'relation' => $relation];
            }
        }

        return $map;
    }

    /** The validated [key, direction] a request asks for, or null (default order). */
    public static function pick(array $map, $sort, $dir): ?array
    {
        if (! is_string($sort) || $sort === '' || ! array_key_exists($sort, $map)) {
            return null;
        }

        return [$sort, is_string($dir) && strtolower($dir) === 'desc' ? 'desc' : 'asc'];
    }

    /** Order the query. Replaces the listing's own order; the primary key breaks ties so pages never overlap. */
    public static function apply($query, array $map, string $key, string $dir)
    {
        $spec  = $map[$key];
        $model = $query->getModel();

        $query->reorder();

        if ($spec['kind'] === 'column') {
            $query->orderBy($model->getTable().'.'.$spec['column'], $dir);
        } else {
            $rel = $model->{$spec['relation']}();
            $sub = $rel->getRelated()->newQuery()
                ->select($rel->getRelated()->getTable().'.'.$spec['column'])
                ->whereColumn($rel->getQualifiedOwnerKeyName(), $model->getTable().'.'.$rel->getForeignKeyName())
                ->limit(1);
            $query->orderBy($sub, $dir);
        }

        return $query->orderBy($model->getQualifiedKeyName(), $dir);
    }

    /**
     * Turn the matching header cells of an already-rendered table into sort buttons.
     *
     * @param  array{map: array, key: ?string, dir: string}|null  $state
     */
    public static function headers(string $html, ?array $state): string
    {
        if (! $state || ! $state['map'] || ! str_contains($html, '<thead')) {
            return $html;
        }

        $labels = [];
        foreach ($state['map'] as $key => $spec) {
            foreach ([$spec['label'], __($spec['label'])] as $text) {
                $labels[self::norm($text)] ??= $key;
            }
        }

        return preg_replace_callback('~<thead\b.*?</thead>~is', function ($thead) use ($labels, $state) {
            $seen = [];

            return preg_replace_callback('~<th\b([^>]*)>(.*?)</th>~is', function ($m) use ($labels, $state, &$seen) {
                [$all, $attrs, $inner] = $m;

                if (preg_match('~colspan\s*=\s*["\']?([2-9]|\d\d)~i', $attrs)
                    || preg_match('~<(input|button|select|a|th)\b~i', $inner)
                    || str_contains($attrs, 'data-no-sort')) {
                    return $all;
                }

                $norm = self::norm($inner);
                $key  = $labels[$norm] ?? null;

                if ($key === null || isset($seen[$key])) {
                    return $all;
                }
                $seen[$key] = true;

                $active = $state['key'] === $key;
                $aria   = $active ? ($state['dir'] === 'desc' ? 'descending' : 'ascending') : 'none';
                $next   = ! $active ? 'asc' : ($state['dir'] === 'asc' ? 'desc' : '');
                $attrs  = preg_replace('~\saria-sort\s*=\s*("[^"]*"|\'[^\']*\')~i', '', $attrs);

                return '<th'.$attrs.' aria-sort="'.$aria.'">'
                    .'<button type="button" class="ts-btn" data-sort-key="'.e($key).'" data-sort-next="'.$next.'"'
                    .' title="'.e(__('Sort by :column', ['column' => trim(strip_tags($inner))])).'">'
                    .$inner.'<span class="ts-ind" aria-hidden="true"></span></button></th>';
            }, $thead[0]);
        }, $html);
    }

    private static function norm(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
    }

    private static function hasColumn(string $table, string $column): bool
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $column)) {
            return false;
        }

        self::$columns[$table] ??= Schema::getColumnListing($table);

        return in_array($column, self::$columns[$table], true);
    }
}
