<?php

namespace App\Lib;

/**
 * Turns one column declaration into both an Excel sheet and a PDF table.
 *
 * A listing declares its export columns once, as heading => spec:
 *
 *     [
 *         'SL'       => null,                                   // row number
 *         'Name'     => 'name',                                 // attribute
 *         'Category' => 'category.name',                        // relation path
 *         'Total'    => fn ($row) => number_format($row->total, 2),
 *     ]
 *
 * A string spec goes through data_get(), so a null relation yields an empty
 * cell instead of an error. A closure receives ($record, $index) — the index is
 * zero-based, so the SL column is $i + 1.
 *
 * Both App\Exports\ListExport and report.list_pdf read the same map, which is
 * the point: one declaration, never two views to keep in step.
 */
class ListColumns
{
    /** Column headings, translated, in declaration order. */
    public static function headings(array $columns): array
    {
        return array_map(fn ($heading) => __($heading), array_keys($columns));
    }

    /** One record rendered as a flat array of cell values. */
    public static function row($record, array $columns, int $index): array
    {
        $cells = [];

        foreach ($columns as $heading => $spec) {
            $cells[] = self::value($record, $spec, $index);
        }

        return $cells;
    }

    /** Every record as a flat array of arrays. */
    public static function rows($records, array $columns): array
    {
        $out = [];
        $i = 0;

        foreach ($records as $record) {
            $out[] = self::row($record, $columns, $i++);
        }

        return $out;
    }

    /**
     * Resolve one cell.
     *
     * A null spec means "row number", which is the overwhelmingly common first
     * column and not worth writing a closure for every time.
     */
    public static function value($record, $spec, int $index)
    {
        if ($spec === null) {
            return $index + 1;
        }

        // A string is always an attribute path: 'date' and 'key' are also the
        // names of PHP functions.
        if (!is_string($spec) && is_callable($spec)) {
            return $spec($record, $index);
        }

        $value = data_get($record, $spec);

        // Excel writes null as an empty cell either way; be explicit so the PDF
        // and the sheet agree.
        return $value ?? '';
    }
}
