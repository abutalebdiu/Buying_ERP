<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Traits\ProcessByDate;
use App\Models\Product\Product;
use App\Models\Product\ProductBrand;
use App\Models\Product\ProductCategory;
use App\Traits\PrintTrait;

class StockAdjustmentController extends Controller
{
    use ProcessByDate, PrintTrait;

    public $from;
    public $to;

    public function __construct()
    {
        [$this->from, $this->to] = $this->processByDateRange(request());
    }

    public function stockadjustment(Request $request)
    {
        $data['range_date'] = $this->processByDateRange($request)[0] . 'to' . $this->processByDateRange($request)[1];
        $data['brands'] = $this->getBrands();
        $data['categories'] = $this->getCategories();
        $data['products'] = $this->getProducts($request);

        if(isset($request->print_type) && $request->print_type != ''){
            return $this->print($request, 'stockadjustment', $data);
        }

        return view('report.stockadjustment.index', $data);
    }


    protected function getBrands()
    {
        return ProductBrand::get();
    }

    protected function getCategories()
    {
        return ProductCategory::get();
    }

    protected function getProducts($request)
    {

        $query = Product::query();

        if (isset($request->brand_id) && $request->brand_id !== 'all') {
            $query->where('product_brand_id', $request->brand_id);
        }

        if (isset($request->category_id) && $request->category_id !== 'all') {
            $query->where('product_category_id', $request->category_id);
        }

        return $query->whereBetween('created_at', [$this->from, $this->to])->with('brand', 'category')->get();
    }
}
