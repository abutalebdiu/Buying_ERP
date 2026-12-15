<?php

namespace App\Exports\Report;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * A report as an Excel or CSV file (App\Traits\PrintTrait).
 *
 * It renders the same print view as the PDF with `layout` false: the company,
 * report title and period on top, then the report's own table, without the
 * letterhead picture or the page styling.
 */
class Report implements FromView, ShouldAutoSize, WithTitle
{
    public function __construct(protected string $view, protected array $data = [])
    {
    }

    public function view(): View
    {
        return view($this->view, ['data' => $this->data, 'layout' => false]);
    }

    public function title(): string
    {
        return mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', (string) ($this->data['report_title'] ?? 'Report')), 0, 31);
    }
}
