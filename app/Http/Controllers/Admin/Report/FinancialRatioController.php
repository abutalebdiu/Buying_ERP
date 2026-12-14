<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\FinancialRatios;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/**
 * Return on investment and the ratios around it — Step 8 of
 * docs/accounting-plan.md.
 */
class FinancialRatioController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function ratios(Request $request)
    {
        [$from, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $data = [
            'range_date' => $from . 'to' . $to,
            'report'     => FinancialRatios::build($from, $to),
            'kind'       => in_array($request->kind, ['products', 'categories', 'brands'], true)
                ? $request->kind : 'products',
        ];

        if ($request->print_type) {
            return $this->print($request, 'ratios', $data);
        }

        return view('report.ratios.index', $data);
    }
}
