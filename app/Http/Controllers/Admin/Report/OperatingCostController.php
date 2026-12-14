<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\OperatingCost;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/** What it costs to run the business — Step 10 of docs/accounting-plan.md. */
class OperatingCostController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function operatingcost(Request $request)
    {
        [$from, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $data = [
            'range_date' => $from . 'to' . $to,
            'report'     => OperatingCost::build($from, $to),
        ];

        if ($request->print_type) {
            return $this->print($request, 'operatingcost', $data);
        }

        return view('report.operatingcost.index', $data);
    }
}
