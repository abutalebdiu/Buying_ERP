<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Every party's ledger in one workbook, a sheet each. */
class PartyStatementsExport implements Export, WithMultipleSheets
{
    public function __construct(protected Collection $statements, protected string $side, protected bool $withBalance = true)
    {
    }

    public function sheets(): array
    {
        $seen   = [];
        $sheets = [];

        foreach ($this->statements as $statement) {
            $sheet = new PartyStatementExport($statement, $this->withBalance);
            // Two parties with the same name would make Excel refuse the file.
            $title = $sheet->title();
            $seen[$title] = ($seen[$title] ?? 0) + 1;
            if ($seen[$title] > 1) {
                $sheet = new class($statement, $this->withBalance, $title, $seen[$title]) extends PartyStatementExport {
                    public function __construct(array $statement, bool $withBalance, private string $base, private int $n)
                    {
                        parent::__construct($statement, $withBalance);
                    }

                    public function title(): string
                    {
                        $suffix = ' (' . $this->n . ')';

                        return mb_substr($this->base, 0, 31 - mb_strlen($suffix)) . $suffix;
                    }
                };
            }
            $sheets[] = $sheet;
        }

        return $sheets;
    }
}
