<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\InventoryValue;
use App\Models\Product\Product;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/**
 * What the stock is worth, FIFO — Step 7 of docs/accounting-plan.md.
 *
 * The report exists as much to compare two numbers as to list them: what the
 * stock records say the goods are worth, against what the Inventory account in
 * the books says. They should agree; when they do not, something has moved
 * stock without telling the journal, and that is worth knowing.
 */
class InventoryValueController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function inventoryvalue(Request $request)
    {
        [, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $asAt = $request->as_at ?: $to;

        $products = Product::where('status', 'Active')
            ->when($request->search, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('code', 'like', '%' . $request->search . '%')))
            ->orderBy('name')->get(['id', 'name', 'code', 'purchase_price']);

        $valued = InventoryValue::onHand($products->pluck('id')->all(), $asAt);

        $rows = $products->map(fn ($product) => [
            'product' => $product,
            'qty'     => $valued[$product->id]['qty'] ?? 0,
            'value'   => $valued[$product->id]['value'] ?? 0,
            'unit'    => $valued[$product->id]['unit'] ?? 0,
            'layers'  => $valued[$product->id]['layers'] ?? [],
        ])->filter(fn ($row) => $request->has('show_all') || abs($row['qty']) > 0.0001)->values();

        $stock  = round((float) $rows->sum('value'), 2);
        $ledger = InventoryValue::ledgerBalance($asAt);

        $data = [
            'range_date' => $asAt . 'to' . $asAt,
            'as_of'      => $asAt,
            'report_title' => 'Inventory Valuation',
            'report'     => [
                'as_at'      => $asAt,
                'rows'       => $rows,
                'stock'      => $stock,
                'ledger'     => $ledger,
                'difference' => round($stock - $ledger, 2),
                'agrees'     => abs($stock - $ledger) < 0.005,
            ],
        ];

        if ($request->print_type) {
            return $this->print($request, 'inventoryvalue', $data);
        }

        return view('report.inventory.index', $data);
    }
}
