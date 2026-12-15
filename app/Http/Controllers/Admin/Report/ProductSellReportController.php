<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\ProductLineReport;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/**
 * Product Sales Report: every product line sold in the period (see App\Lib\ProductLineReport).
 * Buyer orders count only while the books count them as sales (Order::countedAsSales()).
 */
class ProductSellReportController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function productsalesreport(Request $request)
    {
        [$from, $to] = $this->processByDateRange($request);

        $data = ProductLineReport::build('sale', $from, $to, $request) + ['report_title' => 'Product Sales Report'];

        if ($request->print_type) {
            return $this->print($request, 'productsale', $data);
        }

        return view('report.productline.index', $data + [
            'title' => 'Product Sales Report', 'url' => 'admin.reports.productsalesreport', 'icon' => 'bi-cart-check',
        ]);
    }
}
