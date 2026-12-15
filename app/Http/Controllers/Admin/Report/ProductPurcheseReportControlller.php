<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\ProductLineReport;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/** Product Purchase Report: every product line bought in the period (see App\Lib\ProductLineReport). */
class ProductPurcheseReportControlller extends Controller
{
    use ProcessByDate, PrintTrait;

    public function productpurchasereport(Request $request)
    {
        [$from, $to] = $this->processByDateRange($request);

        $data = ProductLineReport::build('purchase', $from, $to, $request) + ['report_title' => 'Product Purchase Report'];

        if ($request->print_type) {
            return $this->print($request, 'productpurchase', $data);
        }

        return view('report.productline.index', $data + [
            'title' => 'Product Purchase Report', 'url' => 'admin.reports.productpurchasereport', 'icon' => 'bi-bag',
        ]);
    }
}
