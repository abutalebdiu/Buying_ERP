<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\ProfitLoss;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

class ProfitLossController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function profitloss(Request $request)
    {
        [$from, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $data = [
            'range_date' => $from . 'to' . $to,
            'report'     => ProfitLoss::build($from, $to),
        ];

        if ($request->print_type) {
            return $this->print($request, 'profitlos', $data);
        }

        return view('report.profitloss.index', $data);
    }
}
