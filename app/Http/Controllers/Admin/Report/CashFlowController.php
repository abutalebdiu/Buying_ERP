<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\CashFlow;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/** The cash flow statement. */
class CashFlowController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function cashflow(Request $request)
    {
        [$from, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $data = [
            'range_date' => $from . 'to' . $to,
            'report'     => CashFlow::build($from, $to),
        ];

        if ($request->print_type) {
            return $this->print($request, 'cashflow', $data);
        }

        return view('report.cashflow.index', $data);
    }
}
