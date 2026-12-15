<?php

namespace App\Exports;

use App\Lib\ListColumns;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * A listing as an Excel sheet, from the same column map as its PDF
 * (App\Lib\ListColumns, App\Traits\AjaxTable::exportResponse()).
 *
 * Amounts shown with thousands commas ("1,250.00") are written as numbers, so
 * the sheet can be added up; everything else stays as text. A zero stays a
 * zero (strict null comparison), rather than an empty cell.
 */
class ListExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithStrictNullComparison
{
    public function __construct(protected $records, protected array $columns, protected array $footer = [])
    {
    }

    public function headings(): array
    {
        return ListColumns::headings($this->columns);
    }

    public function array(): array
    {
        $rows = array_map(fn ($row) => array_map([$this, 'cell'], $row), ListColumns::rows($this->records, $this->columns));

        if ($this->footer) {
            $rows[] = array_map(fn ($heading) => $this->cell($this->footer[$heading] ?? ''), array_keys($this->columns));
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $styles = [1 => ['font' => ['bold' => true]]];
        if ($this->footer) {
            $styles[count($this->records) + 2] = ['font' => ['bold' => true]];
        }

        return $styles;
    }

    protected function cell($value)
    {
        if (is_string($value) && preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', trim($value))) {
            return (float) str_replace(',', '', trim($value));
        }
        if (is_string($value) && preg_match('/^-?\d+\.\d+$/', trim($value))) {
            return (float) trim($value);
        }

        return $value;
    }
}
