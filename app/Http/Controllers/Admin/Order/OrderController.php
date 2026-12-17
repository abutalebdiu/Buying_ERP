<?php

namespace App\Http\Controllers\Admin\Order;

use App\Models\User;
use App\Http\Requests\SalesDocumentRequest;
use App\Lib\CustomerBalance;
use App\Lib\DocumentSearch;
use App\Lib\DocumentTerms;
use App\Lib\DocumentTotals;
use App\Lib\OrderBalance;
use App\Lib\OrderSummary;
use App\Models\HR\Employee;
use App\Models\Order\Order;
use App\Models\Order\Quotation;
use Illuminate\Http\Request;
use App\Models\Product\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'              => null,
            'Invoice No'      => 'invoice_no',
            'Date'            => 'date',
            'PO No'           => 'po_number',
            'PO Date'         => 'po_date',
            'Customer'        => 'customer.company_name',
            'Total QTY'       => fn ($o) => 0 + $o->orderdetail_sum_qty,
            'Purchase Amount' => fn ($o) => number_format($o->purchase_amount, 2),
            'Sub Total'       => fn ($o) => number_format($o->sub_total, 2),
            'Discount'        => fn ($o) => number_format($o->discount_amount, 2),
            'AIT'             => fn ($o) => number_format($o->ait_amount, 2),
            'VAT'             => fn ($o) => number_format($o->vat_amount, 2),
            'Total Amount'    => fn ($o) => number_format($o->totalamount, 2),
            'Previous Due'    => fn ($o) => $o->previous_due === null ? '' : number_format($o->previous_due, 2),
            'Total Due'       => fn ($o) => $o->total_due === null ? '' : number_format($o->total_due, 2),
            'Return Amount'   => fn ($o) => number_format($o->return_amount, 2),
            // SAL-07: cash and advance received; what the customer withheld at source is its own column,
            // and Net / Due are the figures the order screen shows (Due is OrderBalance's order_due).
            'Paid'            => fn ($o) => number_format(0 + $o->orderpayments_sum_total_amount, 2),
            'Tax Withheld'    => fn ($o) => number_format(0 + $o->orderpayments_sum_less_amount, 2),
            'Net Amount'      => fn ($o) => number_format((float) $o->totalamount - (float) $o->return_amount, 2),
            'Due'             => fn ($o) => number_format((float) $o->order_due, 2),
            'Reference'       => 'reference.name',
            'Payment Status'  => 'payment_status',
            'Status'          => 'status',
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Purchase Amount' => 'purchase_amount',
            'Sub Total' => 'sub_total',
            'Discount' => 'discount_amount',
            'AIT' => 'ait_amount',
            'VAT' => 'vat_amount',
            'Total Amount' => 'totalamount',
            'Previous Due' => 'previous_due',
            'Total Due' => 'total_due',
            'Return Amount' => 'return_amount',
            'Net Amount' => 'net_amount',
            'Due Amount' => 'order_due',
            'Profit' => 'profit',
        ];
    }

    public function index(Request $request)
    {
        $data['customers'] = User::where('type', 'customer')->get(['id', 'company_name']);

        // The list renders five per-row sums over two relations plus two
        // belongsTo lookups; without this each row costs its own queries.
        $query = Order::query()
            ->with(['customer:id,company_name', 'reference:id,name'])
            ->withSum('orderdetail as orderdetail_sum_qty', 'qty')
            ->withSum('orderpayments as orderpayments_sum_advance_amount', 'advance_amount')
            ->withSum('orderpayments as orderpayments_sum_amount', 'amount')
            ->withSum('orderpayments as orderpayments_sum_less_amount', 'less_amount')
            ->withSum('orderpayments as orderpayments_sum_total_amount', 'total_amount')
            ->latest();

        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        $this->applySearch($request, $query, ['invoice_no', 'oid', 'po_number', 'customer.company_name']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Order List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('totalamount');
        $data['orders']      = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.orders.orders.inc.table', $data)) {
            return $response;
        }

        return view('admin.orders.orders.view', $data);
    }


    public function create(Request $request)
    {
        // Copy: a new order starting from an earlier one (same buyer, lines, prices, terms); nothing is saved
        // until the form is sent, so payments, dates and the PO number are never carried over.
        if ($request->filled('copy_from')) {
            $source = Order::with('orderdetail.product')->find((int) $request->input('copy_from'));
            if (! $source) {
                return to_route('admin.order.index')->withNotify([['error', __('That order was not found.')]]);
            }

            return $this->form($this->fromOrder($source), $source);
        }

        if (!$request->quotation_id) {
            return $this->form(new Order());
        }

        $quotation = Quotation::with('quotationdetail.product')->findOrFail($request->quotation_id);

        // A submission nobody has approved is not yet part of the business.
        if ($quotation->approval_status !== 'Approved') {
            return to_route('admin.quotation.show', $quotation->id)
                ->withNotify([['error', 'Approve the quotation before creating an order from it.']]);
        }

        return $this->form($this->fromQuotation($quotation));
    }

    /** An unsaved order carrying an earlier order's buyer, lines and terms, for the form to start from. */
    private function fromOrder(Order $source): Order
    {
        $order = new Order($source->only(
            'customer_id', 'note', 'reference_id', 'discount_type', 'discount', 'ait_type', 'ait', 'vat_type', 'vat', 'terms', 'challan_terms'
        ));

        return $order->setRelation('orderdetail', $source->orderdetail->map(function ($line) {
            $item = new \App\Models\Order\OrderDetail([
                'product_id'     => $line->product_id,
                'price'          => $line->price,
                'qty'            => $line->qty,
                'remarks'        => $line->remarks,
                'purchase_price' => (float) $line->product?->purchase_price,
            ]);

            return $item->setRelation('product', $line->product);
        }));
    }

    /**
     * After a copied order is saved: the merchandising details of the earlier order (business model, currency,
     * terms of sale, ports, tolerance, commission; per line style, colour, unit, factory and prices) come along,
     * so only quantities and dates need changing. Status, dates, size grids and deliveries start fresh.
     */
    private function copyMerch(Order $order, Order $source): void
    {
        $order->forceFill($source->only(array_merge(\App\Support\OrderMerch::HEADER_FIELDS, ['branch_id', 'cost_center_id'])))->save();
        $lines = $source->orderdetail()->get()->keyBy('product_id');
        foreach ($order->orderdetail()->get() as $line) {
            if ($from = $lines[$line->product_id ?? ''] ?? null) {
                $fields = array_diff(\App\Support\OrderMerch::LINE_FIELDS, ['ship_on']);
                $line->forceFill($from->only(array_merge($fields, ['buyer_price'])))->save();
            }
        }
        \App\Lib\Audit::record('copied', $order, null, ['copied_from' => $source->oid ?: $source->id]);
    }

    /** An unsaved order carrying the quotation's contents, for the form to start from. */
    private function fromQuotation(Quotation $quotation): Order
    {
        $order = new Order($quotation->only(
            'customer_id', 'note', 'discount_type', 'discount', 'ait_type', 'ait', 'vat_type', 'vat'
        ) + [
            'quotation_id' => $quotation->id,
            'reference_id' => $quotation->employee_id,
            // Null leaves the default terms ticked; the quotation's own wording wins.
            'terms'        => $quotation->terms,
        ]);

        return $order->setRelation('orderdetail', $quotation->quotationdetail->map(function ($line) {
            $item = new \App\Models\Order\OrderDetail([
                'product_id'     => $line->product_id,
                'price'          => $line->price,
                'qty'            => $line->qty,
                'remarks'        => $line->note,
                // Cost is taken at the time of sale, not at the time of quoting.
                'purchase_price' => (float) $line->product?->purchase_price,
            ]);

            return $item->setRelation('product', $line->product);
        }));
    }

    private function form(Order $order, ?Order $copyFrom = null)
    {
        return view('admin.orders.orders.form', [
            'order'      => $order,
            'copyFrom'   => $copyFrom,
            'references' => Employee::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function searchReferance(Request $request)
    {
        return DocumentSearch::employees($request);
    }

    /** select2 source for the product box; also used by the stock and damage screens. */
    public function searchProduct(Request $request)
    {
        return DocumentSearch::products($request);
    }

    /** select2 source for the customer box; also used by the support screen. */
    public function searchCustomer(Request $request)
    {
        return DocumentSearch::customers($request, withDue: true);
    }

    public function store(SalesDocumentRequest $request)
    {
        $order = DB::transaction(function () use ($request) {
            $customer = User::findOrFail($request->customer_id);

            // Read before the new order exists, or it would count itself.
            $previous = (float) $customer->receivable($customer->id);

            $order = $this->save(new Order([
                'status'                 => 'Active',
                'entry_id'               => auth('admin')->id(),
                'previous_due'           => $previous,
                'return_amount'          => 0,
                'return_purchase_amount' => 0,
                'quotation_id'           => $request->quotation_id,
            ]), $request);

            $order->oid = 'TTL-' . $customer->short_company_name . '-' . date('Y') . '-' . $order->id;
            $order->save();

            if ($request->filled('copy_from') && ($source = Order::find((int) $request->input('copy_from')))) {
                $this->copyMerch($order, $source);
            }

            return $order;
        });

        return to_route('admin.order.show', $order->id)
            ->withNotify([['success', 'Order created successfully']]);
    }

    public function show(Order $order)
    {
        $order->load('orderdetail.product', 'orderdetail.orderreturndetail', 'customer', 'reference', 'orderpayments', 'quotation');

        $order->load('orderpayments.account', 'orderpayments.paymentmethod', 'orderpayments.entryuser', 'orderreturn.returnpayments');

        $summary = OrderSummary::of($order);

        return view('admin.orders.orders.show', compact('order', 'summary'));
    }

    public function edit(Order $order)
    {
        $order->load('orderdetail.product', 'orderdetail.orderreturndetail', 'customer');

        return $this->form($order);
    }

    public function update(SalesDocumentRequest $request, Order $order)
    {
        // A confirmed order keeps every change as a revision (design 7.5), whichever screen made it.
        $before = \App\Support\OrderMerch::isConfirmed($order) ? \App\Support\OrderMerch::snapshot($order) : null;

        if ($order->isLocked()) {
            $this->assertMoneyUnchanged($request, $order);

            DB::transaction(fn () => $this->saveDetails($request, $order));
            if ($before) {
                \App\Support\OrderMerch::recordRevision($order, $before, 'Changed on the order form');
            }

            return to_route('admin.order.show', $order->id)
                ->withNotify([['success', 'Order details updated. Amounts are locked by the payment or return.']]);
        }

        $customerChanged = (int) $request->customer_id !== (int) $order->customer_id;

        if ($customerChanged && ($order->orderpayments()->exists() || $order->orderreturn()->exists())) {
            throw ValidationException::withMessages([
                'customer_id' => 'The customer cannot be changed after a payment or return has been recorded.',
            ]);
        }

        DB::transaction(function () use ($request, $order, $customerChanged) {
            $previousCustomer = (int) $order->customer_id;

            // A different customer carries a different earlier balance.
            if ($customerChanged) {
                $customer = User::findOrFail($request->customer_id);
                $order->previous_due = (float) $customer->receivable($customer->id);
            }

            $order->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($order, $request);

            // Whatever due payments had covered on this order is free again.
            if ($customerChanged) {
                CustomerBalance::refresh($previousCustomer);
            }
        });
        if ($before) {
            \App\Support\OrderMerch::recordRevision($order, $before, 'Changed on the order form');
        }

        return to_route('admin.order.show', $order->id)
            ->withNotify([['success', 'Order updated successfully']]);
    }

    /** Refuses a locked order whose posted form would change any money figure. */
    private function assertMoneyUnchanged(SalesDocumentRequest $request, Order $order): void
    {
        $lines = fn ($rows) => collect($rows)->mapWithKeys(fn ($line) => [
            (int) $line['product_id'] => round((float) $line['qty'], 4) . ' x ' . round((float) $line['price'], 2),
        ])->sortKeys()->all();

        $rates = function (array $input) {
            $out = [];

            foreach (['discount', 'ait', 'vat'] as $key) {
                $value = round((float) ($input[$key] ?? 0), 2);
                // a zero is a zero whichever way it is expressed
                $out[$key] = $value == 0.0 ? '0' : ($input[$key . '_type'] ?? 'Fixed') . ' ' . $value;
            }

            return $out;
        };

        $same = (int) $request->customer_id === (int) $order->customer_id
            && date('Y-m-d', strtotime($request->date)) === date('Y-m-d', strtotime($order->date))
            && $lines($request->validated('items')) === $lines($order->orderdetail()->get(['product_id', 'qty', 'price'])->toArray())
            && $rates($request->all()) === $rates($order->only('discount_type', 'discount', 'ait_type', 'ait', 'vat_type', 'vat'));

        if (!$same) {
            throw ValidationException::withMessages(['items' => $order->lockedMessage()]);
        }
    }

    /** What may still change on a locked order: references, notes and terms. */
    private function saveDetails(SalesDocumentRequest $request, Order $order): void
    {
        $order->fill([
            'reference_id'  => $request->reference_id,
            'invoice_no'    => $request->invoice_no,
            'po_number'     => $request->po_number,
            'po_date'       => $request->po_date,
            'note'          => $request->note,
            'terms'         => DocumentTerms::fromInput($request->input('terms')),
            'challan_terms' => DocumentTerms::fromInput($request->input('challan_terms')),
            'edit_id'       => auth('admin')->id(),
            'edit_at'       => now(),
        ])->save();

        $notes = collect($request->validated('items'))->keyBy('product_id');

        foreach ($order->orderdetail()->get() as $line) {
            $note = $notes[$line->product_id ?? '']['note'] ?? null;

            if ((string) $line->remarks !== (string) $note) {
                $line->update(['remarks' => $note, 'edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            }
        }

        OrderBalance::refresh($order);
    }

    /**
     * Writes the header and its lines.
     *
     * Lines are updated in place: order returns point at order_details.id, so
     * deleting and re-creating them on every edit cut returns loose.
     */
    private function save(Order $order, SalesDocumentRequest $request): Order
    {
        $items    = $request->validated('items');
        $existing = $order->exists ? $order->orderdetail()->with('orderreturndetail')->get()->keyBy('product_id') : collect();
        $products = Product::whereIn('id', array_column($items, 'product_id'))->get()->keyBy('id');
        $subTotal = collect($items)->sum(fn ($i) => DocumentTotals::line($i['price'], $i['qty']));

        $wanted  = array_map('intval', array_column($items, 'product_id'));
        // Not except(): on an Eloquent collection that matches model ids, not these keys.
        $removed = $existing->reject(fn ($line) => in_array((int) $line->product_id, $wanted, true));

        if ($removed->contains(fn ($line) => $line->orderreturndetail->isNotEmpty())) {
            throw ValidationException::withMessages(['items' => 'An item with a recorded return cannot be removed.']);
        }

        // A line that merchandising has already planned (deliveries, a size breakdown) is kept until those go.
        $planned = $removed->isEmpty() ? false
            : \Illuminate\Support\Facades\DB::table('order_deliveries')->whereIn('order_detail_id', $removed->pluck('id'))->whereNull('deleted_at')->exists()
              || \Illuminate\Support\Facades\DB::table('order_size_breakdowns')->whereIn('order_detail_id', $removed->pluck('id'))->exists();
        if ($planned) {
            throw ValidationException::withMessages(['items' => 'An item with planned deliveries or a size breakdown cannot be removed. Remove those on the merchandising page first.']);
        }

        $order->fill(DocumentTotals::calculate($subTotal, $request->all()) + [
            'date'          => $request->date,
            'customer_id'   => $request->customer_id,
            'reference_id'  => $request->reference_id,
            'invoice_no'    => $request->invoice_no,
            'po_number'     => $request->po_number,
            'po_date'       => $request->po_date,
            'note'          => $request->note,
            'terms'         => DocumentTerms::fromInput($request->input('terms')),
            'challan_terms' => DocumentTerms::fromInput($request->input('challan_terms')),
        ])->save();

        foreach ($items as $index => $item) {
            $line     = $existing->get($item['product_id']) ?? $order->orderdetail()->make(['entry_id' => auth('admin')->id()]);
            $returned = $line->exists ? (float) $line->orderreturndetail->sum('qty') : 0;

            if ($item['qty'] < $returned) {
                throw ValidationException::withMessages([
                    "items.$index.qty" => "Quantity cannot be less than the {$returned} already returned.",
                ]);
            }

            // Unit cost at the time of sale; kept as recorded when editing.
            //
            // Struck FIFO against the purchase layers on hand (Step 7 of
            // docs/accounting-plan.md), and stored, because the cost of a sale
            // is a fact about the day it happened. With no purchase history
            // the layers fall back to the product's own purchase price, which
            // is what this did before FIFO existed.
            // The TOTAL is what FIFO actually answers; the unit price is that
            // divided back out, for display. Rounding the unit first and then
            // multiplying loses paisa against the layers it came from, and the
            // Inventory account would drift by the difference.
            //
            // SAL-05: an edit that RAISES the quantity strikes only the extra units against the layers that
            // are still on hand (the line's own units are already consumed from them); one that lowers it
            // scales the recorded cost down in proportion. Re-pricing the extra units at the old unit
            // cost left Inventory and the cost of goods sold out of step with FIFO.
            if ($line->exists) {
                $oldQty   = (float) $line->qty;
                $oldTotal = (float) $line->purchase_total > 0 ? (float) $line->purchase_total : round((float) $line->purchase_price * $oldQty, 2);

                $total = (float) $item['qty'] > $oldQty
                    ? round($oldTotal + \App\Lib\InventoryValue::costOf((int) $item['product_id'], (float) $item['qty'] - $oldQty), 2)
                    : ((float) $item['qty'] === $oldQty || $oldQty <= 0 ? $oldTotal : round($oldTotal * (float) $item['qty'] / $oldQty, 2));
            } else {
                $total = \App\Lib\InventoryValue::costOf((int) $item['product_id'], (float) $item['qty']);
            }

            $cost = $item['qty'] > 0 ? round($total / $item['qty'], 4) : 0.0;

            $line->fill([
                'product_id'     => $item['product_id'],
                'purchase_price' => $cost,
                'purchase_total' => round($total, 2),
                'qty'            => $item['qty'],
                'price'          => $item['price'],
                'amount'         => DocumentTotals::line($item['price'], $item['qty']),
                'remarks'        => $item['note'] ?? null,
            ]);

            if ($line->exists) {
                $line->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            }

            $line->save();
        }

        if ($removed->isNotEmpty()) {
            $removed->each(fn ($line) => \App\Lib\Audit::record('deleted', $line, $line->getAttributes(), null));
            // Deleted deliveries keep their history against the order, not the line that goes.
            \Illuminate\Support\Facades\DB::table('order_deliveries')->whereIn('order_detail_id', $removed->pluck('id'))->whereNotNull('deleted_at')->update(['order_detail_id' => null]);
            $order->orderdetail()->whereIn('id', $removed->pluck('id'))->delete();
        }

        OrderBalance::refreshAfterEdit($order);
        \App\Support\OrderMerch::refresh($order);

        return $order;
    }

    public function destroy(Order $order)
    {
        // Deleting would leave payments and their ledger rows pointing at nothing.
        if ($order->orderpayments()->exists() || $order->orderreturn()->exists()) {
            return back()->withNotify([['error', 'This order has payments or returns. Remove those first.']]);
        }
        if (\App\Support\OrderMerch::isConfirmed($order)) {
            return back()->withNotify([['error', 'A confirmed order is not deleted. Cancel it on its merchandising page.']]);
        }
        foreach (['order_deliveries' => 'deliveries', 'ta_tasks' => 'T&A tasks', 'commission_shares' => 'commission shares'] as $table => $what) {
            if (DB::table($table)->where('order_id', $order->id)->whereNull('deleted_at')->exists()) {
                return back()->withNotify([['error', "This order has {$what}. Remove those on its merchandising page first."]]);
            }
        }

        DB::transaction(function () use ($order) {
            $order->orderdetail()->get()
                ->each(fn ($line) => \App\Lib\Audit::record('deleted', $line, $line->getAttributes(), null));
            // Rows already deleted on the merchandising page would otherwise hold the order in place.
            foreach (['order_deliveries', 'ta_tasks', 'commission_shares'] as $table) {
                DB::table($table)->where('order_id', $order->id)->whereNotNull('deleted_at')->delete();
            }
            $order->orderdetail()->delete();
            $order->delete();

            CustomerBalance::refresh((int) $order->customer_id);
        });

        return to_route('admin.order.index')->withNotify([['success', 'Order deleted successfully']]);
    }


    public function printinvoice($id)
    {
        $data['order'] = Order::with('orderdetail.product', 'customer')->findOrFail($id);
        $pdf = Pdf::loadView('admin.orders.orders.invoice_v2', $data);

        return $pdf->stream('invoice-' . $data['order']->id . '.pdf');
    }

    public function printchallan($id)
    {
        $data['order'] = Order::with('orderdetail.product.country', 'customer')->findOrFail($id);
        $pdf = Pdf::loadView('admin.orders.orders.challan', $data);

        return $pdf->stream('challan-' . $data['order']->id . '.pdf');
    }
}
