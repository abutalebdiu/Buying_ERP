<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

/** Any Blade view that is one plain HTML table, as an Excel sheet. */
class ViewExport implements FromView, ShouldAutoSize
{
    public function __construct(protected string $view, protected array $data = [])
    {
    }

    public function view(): View
    {
        return view($this->view, $this->data);
    }
}
