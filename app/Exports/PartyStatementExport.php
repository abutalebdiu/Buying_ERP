<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

/** One customer's or supplier's ledger (App\Lib\PartyStatement) as an Excel sheet. */
class PartyStatementExport implements FromView, ShouldAutoSize, WithTitle
{
    public function __construct(protected array $statement, protected bool $withBalance = true)
    {
    }

    public function view(): View
    {
        return view('report.partyledger.excel', ['statement' => $this->statement, 'withBalance' => $this->withBalance]);
    }

    /** The party's name, cut to what Excel allows in a sheet name. */
    public function title(): string
    {
        $party = $this->statement['party'];
        $name  = trim((string) ($party->company_name ?: $party->name)) ?: ('Party ' . $party->id);

        return mb_substr(trim(preg_replace('/[\\\\\/\?\*\[\]:]+/', ' ', $name)), 0, 31);
    }
}
