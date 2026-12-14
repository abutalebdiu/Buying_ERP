<?php

namespace App\Http\Controllers\Admin\Product;
use App\Http\Controllers\Controller;

use App\Models\Product\Stock;
use Illuminate\Http\Request;


class StockController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Name' => 'name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Stock::query()
            ->latest();

        $this->applySearch($request, $query, ['name']);
        // no date column on this table — the range filter is deliberately absent.

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Stock List')) {
            return $file;
        }

        $data['stocks'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.products.stocks.inc.table', $data)) {
            return $response;
        }

        return view('admin.products.stocks.view', $data);
    }


    public function create()
    {
        return view('admin.products.stocks.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('stocks', 'name')->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        Stock::create(array_merge($this->safeInput($request), [
            'entry_id'  => auth('admin')->user()->id,
            'status'    => 'Active'
        ]));

        $notify[] = ['success', 'Stock successfully Added'];
        return to_route('admin.stock.index')->withNotify($notify);
    }

    public function show(Stock $stock)
    {
        return view('admin.products.stocks.show',compact('stock'));
    }

    public function edit(Stock $stock)
    {
        return view('admin.products.stocks.edit',compact('stock'));
    }

    public function update(Request $request, Stock $stock)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('stocks', 'name')->ignore($stock->id)->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        $stock->update(array_merge($this->safeInput($request), [
            'edit_id'  => auth('admin')->user()->id,
            'edit_at'  => now(),
        ]));

        $notify[] = ['success', 'Stock successfully Updated'];
        return to_route('admin.stock.index')->withNotify($notify);
    }

    public function destroy(Stock $stock)
    {
        $stock->delete();
        $notify[] = ['success', "Stock deleted successfully"];
        return back()->withNotify($notify);
    }
}
