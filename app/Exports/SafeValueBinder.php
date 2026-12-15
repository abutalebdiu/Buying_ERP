<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * Every Excel and CSV file the app writes goes through this (config/excel.php).
 *
 * Text that starts with = + - or @ is written as plain text, never as a
 * formula, so a name or note typed into the system cannot run as a formula
 * when someone opens the file. Numbers, including negative ones, stay numbers.
 *
 * A figure printed with thousands separators ("1,150.00", "40,000") is written
 * as a number, with the same separators as its display format, so a report
 * opened in Excel can be added up.
 */
class SafeValueBinder extends DefaultValueBinder
{
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $trimmed = trim($value);

            if (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $trimmed)) {
                $cell->setValueExplicit((float) str_replace(',', '', $trimmed), DataType::TYPE_NUMERIC);
                $decimals = strlen((string) strrchr($trimmed, '.')) - 1;
                $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0' . ($decimals > 0 ? '.' . str_repeat('0', $decimals) : ''));

                return true;
            }

            $trimmed = ltrim($value);
            $numeric = is_numeric(str_replace(',', '', $trimmed));
            if ($trimmed !== '' && !$numeric && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $cell->setValueExplicit($value, DataType::TYPE_STRING);

                return true;
            }
        }

        return parent::bindValue($cell, $value);
    }
}
