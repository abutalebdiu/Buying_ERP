<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\ExpenseReport;
use Illuminate\Http\Request;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;

class ExpenseReportController extends Controller
{
    // print() comes from PrintTrait. Without it expensereport() called an
    // undefined method, so every PDF and Excel export of this report was a 500.
    use ProcessByDate, PrintTrait;

    public $from;
    public $to;

    public function __construct()
    {
        [$this->from, $this->to] = $this->processByDateRange(request());
    }

    /** RPT-03: the report itself is App\Lib\ExpenseReport; this only carries the period in and the figures out. */
    public function expensereport(Request $request)
    {
        [$from, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $data = [
            'range_date' => $from . 'to' . $to,
            'report'     => ExpenseReport::build($from, $to),
        ];

        if (isset($request->print_type) && $request->print_type != '') {
            return $this->print($request, 'expense', $data);
        }

        return view('report.expensereport.index', $data);
    }
}
