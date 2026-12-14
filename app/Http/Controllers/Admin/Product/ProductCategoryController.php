<?php

namespace App\Http\Controllers\Admin\Product;
use App\Http\Controllers\Controller;
use App\Models\Product\ProductCategory;
use Illuminate\Http\Request;


class ProductCategoryController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /**
     * Lookup table: ajax, search and pagination only.
     *
     * No PDF/Excel and no date range — this table has neither a business date
     * column nor the row count to make either worth the routes and permissions.
     * Say the word and both are four lines away.
     */
    /** Header text => column for click-to-sort (App\Lib\ListSort); this list has no export map to derive them from. */
    protected function sortableColumns(): array
    {
        return [
            'Name' => 'name',
            'Status' => 'status',
            'ID' => 'id',
        ];
    }

    public function index(Request $request)
    {
        $query = ProductCategory::query()
            ->latest();

        $this->applySearch($request, $query, ['name']);

        $data['categories'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.products.categories.inc.table', $data)) {
            return $response;
        }

        return view('admin.products.categories.view', $data);
    }


    public function create()
    {
        return view('admin.products.categories.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('product_categories', 'name')->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        ProductCategory::create(array_merge($this->safeInput($request), [
            'entry_id'  => auth('admin')->user()->id,
            'status'    => 'Active'
        ]));

        $notify[] = ['success', 'Product Category successfully Added'];
        return to_route('admin.productcategory.index')->withNotify($notify);
    }

    public function show(ProductCategory $productcategory)
    {
         return view('admin.products.categories.show',compact('productcategory'));
    }

    public function edit(ProductCategory $productcategory)
    {
        return view('admin.products.categories.edit',compact('productcategory'));
    }

    public function update(Request $request, ProductCategory $productcategory)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('product_categories', 'name')->ignore($productcategory->id)->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        $productcategory->update(array_merge($this->safeInput($request), [
            'edit_id'  => auth('admin')->user()->id,
            'edit_at'  => now(),
        ]));

        $notify[] = ['success', 'Product Category successfully Updated'];
        return to_route('admin.productcategory.index')->withNotify($notify);
    }

    public function destroy(ProductCategory $productcategory)
    {
        $productcategory->delete();
        $notify[] = ['success', "Product Category deleted successfully"];
        return back()->withNotify($notify);
    }
}
