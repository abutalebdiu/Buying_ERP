<?php

namespace App\Http\Controllers\Admin\Order;

use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Order\Purchse;
use App\Models\Product\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;
use App\Models\Product\ProductStock;
use App\Lib\DocumentSearch;
use App\Lib\DocumentTerms;
use App\Lib\DocumentTotals;
use App\Lib\PurchaseBalance;
use App\Lib\SupplierBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PerchaseController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'PID'            => 'pid',
            'R. Invoice No'  => 'reference_invoice_no',
            'Date'           => 'date',
            'Supplier'       => fn ($p) => optional($p->supplier)->company_name ?: optional($p->supplier)->name,
            'Total QTY'      => fn ($p) => 0 + $p->purchasedetail_sum_qty,
            'Sub Total'      => fn ($p) => number_format($p->sub_total, 2),
            'Discount'       => fn ($p) => number_format($p->discount, 2),
            'AIT'            => fn ($p) => number_format($p->ait, 2),
            'VAT'            => fn ($p) => number_format($p->vat, 2),
            'Transport Cost' => fn ($p) => number_format($p->transport_cost, 2),
            'Total Amount'   => fn ($p) => number_format($p->totalamount, 2),
            'Return Amount'  => fn ($p) => number_format($p->return_amount, 2),
            'Paid'           => fn ($p) => number_format($p->paid_amount, 2),
            'Due'            => fn ($p) => number_format($p->order_due, 2),
            'Entry By'       => 'entryuser.name',
            'Payment Status' => 'payment_status',
            'Status'         => 'status',
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Supplier' => 'supplier.company_name',
            'Sub Total' => 'sub_total',
            'Discount' => 'discount',
            'AIT' => 'ait',
            'VAT' => 'vat',
            'Transport Cost' => 'transport_cost',
            'Total Amount' => 'totalamount',
            'Return' => 'return_amount',
            'Paid' => 'paid_amount',
            'Due' => 'order_due',
            'Entry By' => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        // Same shape as the order and quotation lists: one qty sum over the
        // detail rows plus two belongsTo lookups per row. The sum is aliased so
        // both the table partial and the export column map read the same value.
        $query = Purchse::active()
            ->with(['supplier:id,company_name,name', 'entryuser:id,name'])
            ->withSum('purchasedetail as purchasedetail_sum_qty', 'qty')
            ->latest();

        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $this->applySearch($request, $query, [
            'pid', 'reference_invoice_no', 'supplier.company_name', 'supplier.name',
        ]);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Purchase List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('totalamount');
        $data['totalDue']    = (clone $query)->reorder()->sum('order_due');
        $data['orders']      = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.orders.purchase.inc.table', $data)) {
            return $response;
        }

        $data['suppliers'] = User::where('type', 'supplier')->get(['id', 'company_name', 'name']);

        return view('admin.orders.purchase.view', $data);
    }

    public function create()
    {
        return view('admin.orders.purchase.form', ['purchase' => new Purchse()]);
    }

    public function searchProduct(Request $request)
    {
        return DocumentSearch::products($request);
    }

    public function searchSupplier(Request $request)
    {
        return DocumentSearch::suppliers($request);
    }

    public function store(Request $request)
    {
        $this->validateForm($request);

        $purchase = DB::transaction(function () use ($request) {
            $supplier = User::lockForUpdate()->findOrFail($request->supplier_id);

            // Read before the new purchase exists, or it would count itself.
            $previous = (float) $supplier->payable($supplier->id);

            $purchase = $this->save(new Purchse([
                'status'       => 'Active',
                'entry_id'     => auth('admin')->id(),
                'previous_due' => $previous,
            ]), $request);

            $purchase->pid = 'P000' . $purchase->id;
            $purchase->save();

            return $purchase;
        });

        return to_route('admin.purchase.show', $purchase->id)
            ->withNotify([['success', 'Purchase created successfully']]);
    }

    public function show($id)
    {
        $purchase = Purchse::with('purchasedetail.product', 'purchasedetail.returndetails', 'supplier')->findOrFail($id);

        return view('admin.orders.purchase.show', [
            'purchase' => $purchase,
            'figures'  => PurchaseBalance::figures($purchase),
            'payments' => \App\Models\Account\OrderSupplierPayment::with('paymentmethod', 'account', 'entryuser')
                ->where('purchase_id', $purchase->id)->orderBy('id')->get(),
        ]);
    }

    public function edit($id)
    {
        $purchase = Purchse::with('purchasedetail.product', 'purchasedetail.returndetails', 'supplier')->findOrFail($id);

        return view('admin.orders.purchase.form', compact('purchase'));
    }

    public function update(Request $request, $id)
    {
        $purchase = Purchse::findOrFail($id);

        $this->validateForm($request, $purchase);

        $supplierChanged = (int) $request->supplier_id !== (int) $purchase->supplier_id;

        if ($supplierChanged && ($purchase->payments()->exists() || $purchase->purchasereturn()->exists())) {
            throw ValidationException::withMessages([
                'supplier_id' => 'The supplier cannot be changed after a payment or return has been recorded.',
            ]);
        }

        DB::transaction(function () use ($request, $purchase, $supplierChanged) {
            // Same as store() and the returns: hold the row while it is rewritten.
            $purchase = Purchse::lockForUpdate()->findOrFail($purchase->id);
            $previousSupplier = (int) $purchase->supplier_id;

            if ($supplierChanged) {
                $supplier = User::lockForUpdate()->findOrFail($request->supplier_id);
                $purchase->previous_due = (float) $supplier->payable($supplier->id);
            }

            $purchase->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($purchase, $request);

            // Whatever due payments had covered on this purchase is free again.
            if ($supplierChanged) {
                SupplierBalance::refresh($previousSupplier);
            }
        });

        return to_route('admin.purchase.show', $purchase->id)
            ->withNotify([['success', 'Purchase updated successfully']]);
    }

    private function validateForm(Request $request, ?Purchse $purchase = null): void
    {
        // A banned supplier cannot be picked, but a purchase that already
        // belongs to one must stay editable.
        $supplier = Rule::exists('users', 'id')->where(function ($query) use ($purchase) {
            $query->where('type', 'supplier')->where(fn ($q) => $q->where('status', 1)->orWhere('id', $purchase?->supplier_id ?? 0));
        });

        $request->validate([
            'supplier_id'          => ['required', $supplier],
            'date'                 => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'reference_invoice_no' => 'nullable|string|max:100',
            'media'                => 'nullable|string|max:255',
            'note'                 => 'nullable|string|max:2000',
            'items'                => 'required|array|min:1|max:150',
            'items.*.product_id'   => 'required|distinct|exists:products,id',
            'items.*.qty'          => 'required|numeric|gt:0|max:9999999',
            'items.*.price'        => 'required|numeric|min:0|max:999999999',
            'items.*.note'         => 'nullable|string|max:500',
            'discount'             => 'nullable|numeric|min:0',
            'ait'                  => 'nullable|numeric|min:0',
            'vat'                  => 'nullable|numeric|min:0',
            'transport_cost'       => 'nullable|numeric|min:0',
        ] + DocumentTerms::rules(), [], [
            'supplier_id'        => 'supplier',
            'items'              => 'product list',
            'items.*.product_id' => 'product',
            'items.*.qty'        => 'quantity',
            'items.*.price'      => 'price',
            'items.*.note'       => 'item note',
            'terms.*.body'       => 'term text',
        ]);
    }

    /**
     * Writes the header, its lines and the stock log. All money is recalculated
     * here. Lines are updated in place: purchase returns point at their ids.
     */
    private function save(Purchse $purchase, Request $request): Purchse
    {
        $items    = $request->input('items');
        $existing = $purchase->exists
            ? $purchase->purchasedetail()->with('returndetails')->get()->keyBy('product_id')
            : collect();

        $wanted  = array_map('intval', array_column($items, 'product_id'));
        $removed = $existing->reject(fn ($line) => in_array((int) $line->product_id, $wanted, true));

        if ($removed->contains(fn ($line) => $line->returndetails->isNotEmpty())) {
            throw ValidationException::withMessages(['items' => 'An item with a recorded return cannot be removed.']);
        }

        if ($purchase->exists) {
            $this->assertStockHolds($purchase, $items);
        }

        $subTotal = collect($items)->sum(fn ($i) => DocumentTotals::line($i['price'], $i['qty']));

        $purchase->fill(DocumentTotals::purchase($subTotal, $request->all()) + [
            'date'                 => $request->date,
            'supplier_id'          => $request->supplier_id,
            'reference_invoice_no' => $request->reference_invoice_no,
            'media'                => $request->media,
            'note'                 => $request->note,
            'terms'                => DocumentTerms::fromInput($request->input('terms')),
        ])->save();

        foreach ($items as $index => $item) {
            $line     = $existing->get($item['product_id']) ?? $purchase->purchasedetail()->make(['entry_id' => auth('admin')->id()]);
            $returned = $line->exists ? (float) $line->returndetails->sum('qty') : 0;

            if ($item['qty'] < $returned) {
                throw ValidationException::withMessages([
                    "items.$index.qty" => "Quantity cannot be less than the {$returned} already returned.",
                ]);
            }

            $line->fill([
                'product_id' => $item['product_id'],
                'price'      => $item['price'],
                'qty'        => $item['qty'],
                'amount'     => DocumentTotals::line($item['price'], $item['qty']),
                'note'       => $item['note'] ?? null,
            ]);

            if ($line->exists) {
                $line->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            }

            $line->save();

            ProductStock::updateOrCreate(
                ['purchase_detail_id' => $line->id],
                [
                    'product_id' => $line->product_id,
                    'qty'        => $line->qty,
                    'stock_id'   => 1,
                    'type'       => 'purchase',
                    'status'     => 'Plus',
                    'entry_id'   => auth('admin')->id(),
                ]
            );
        }

        if ($removed->isNotEmpty()) {
            ProductStock::whereIn('purchase_detail_id', $removed->pluck('id'))->delete();
            $purchase->purchasedetail()->whereIn('id', $removed->pluck('id'))->delete();
        }

        PurchaseBalance::refreshAfterEdit($purchase);

        return $purchase;
    }

    /**
     * Refuses a change that would take a product's stock below zero, i.e. below
     * what has already been sold or used. $items is the new line list ([] when
     * the purchase is being deleted). The figure is Product::stockMapFor(); it
     * counts this purchase's current lines, so the change is judged as
     * new quantity - old quantity per product. A line whose product changes is
     * a removal of the old product plus an addition of the new one. Only a
     * reduction is judged, so an existing shortage never blocks an edit that
     * does not make it worse.
     */
    private function assertStockHolds(Purchse $purchase, array $items): void
    {
        $old = $purchase->purchasedetail()->get()->groupBy('product_id')->map(fn ($g) => (float) $g->sum('qty'));
        $new = collect($items)->groupBy('product_id')->map(fn ($g) => (float) $g->sum('qty'));

        $deltas = [];
        foreach ($old->keys()->merge($new->keys())->unique() as $productId) {
            $delta = ($new[$productId] ?? 0) - ($old[$productId] ?? 0);
            if ($delta < 0) {
                $deltas[(int) $productId] = $delta;
            }
        }

        if (!$deltas) {
            return;
        }

        $ids = array_keys($deltas);
        Product::whereIn('id', $ids)->lockForUpdate()->get(['id']);
        $map   = Product::stockMapFor($ids);
        $names = Product::whereIn('id', $ids)->pluck('name', 'id');

        foreach ($deltas as $productId => $delta) {
            $onHand = (float) ($map[$productId] ?? 0);

            if ($onHand + $delta < 0) {
                throw ValidationException::withMessages([
                    'items' => ($names[$productId] ?? ('Product #' . $productId))
                        . ': this purchase brought in ' . (0 + ($old[$productId] ?? 0))
                        . ' and you are ' . ($items ? ('changing it to ' . (0 + ($new[$productId] ?? 0))) : 'deleting it')
                        . ', but only ' . (0 + $onHand) . ' are on hand, so ' . (0 + (-$delta - $onHand))
                        . ' already sold or used would be left with no purchase behind them.',
                ]);
            }
        }
    }

    public function destroy($id)
    {
        $purchase = Purchse::findOrFail($id);

        // Deleting would leave payments and their ledger rows pointing at nothing.
        if ($purchase->payments()->exists() || $purchase->purchasereturn()->exists()) {
            return back()->withNotify([['error', 'This purchase has payments or returns. Remove those first.']]);
        }

        $refusal = null;

        DB::transaction(function () use ($purchase, &$refusal) {
            $purchase = Purchse::lockForUpdate()->findOrFail($purchase->id);

            try {
                $this->assertStockHolds($purchase, []);
            } catch (ValidationException $e) {
                $refusal = collect($e->errors())->flatten()->first();
                return;
            }

            ProductStock::whereIn('purchase_detail_id', $purchase->purchasedetail()->pluck('id'))->delete();
            $purchase->purchasedetail()->delete();
            $purchase->delete();

            SupplierBalance::refresh((int) $purchase->supplier_id);
        });

        if ($refusal) {
            return back()->withNotify([['error', $refusal]]);
        }

        return to_route('admin.purchase.index')->withNotify([['success', 'Purchase deleted successfully']]);
    }

    public function printinvoice($id)
    {
        $data['purchase'] = Purchse::with('purchasedetail.product', 'supplier')->findOrFail($id);
        $pdf = Pdf::loadView('admin.orders.purchase.invoice', $data);

        return $pdf->stream(($data['purchase']->pid ?: 'purchase') . '.pdf');
    }
}
