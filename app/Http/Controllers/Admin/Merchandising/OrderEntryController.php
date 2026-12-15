<?php

namespace App\Http\Controllers\Admin\Merchandising;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Lib\OrderBalance;
use App\Models\Order\Order;
use App\Models\Order\OrderDetail;
use App\Models\Order\Quotation;
use App\Models\User;
use App\Support\Commission;
use App\Support\OrderMerch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The buyer's order as a buying house takes it (replaces the old BDT order form, App\Support\OldSales):
 * buyer, buyer's PO, and lines of style, colour, quantity, buyer price and factory price in the order's
 * currency. No VAT, AIT, discount or stock cost: an export order earns through commercial invoices and
 * commission. A new order starts as Draft on the Order Board; it can start from an approved price offer
 * or from an earlier order. Terms of sale are on the order's Terms page; a change to a confirmed order is
 * kept as a revision.
 */
class OrderEntryController extends Controller
{
    /** Tables whose rows hang on an order line; a line any of them uses is not removed. */
    private const LINE_USERS = [
        'order_deliveries' => 'deliveries', 'order_size_breakdowns' => 'a size breakdown', 'factory_po_lines' => 'factory PO lines',
        'shipment_lines' => 'shipments', 'ci_lines' => 'commercial invoices', 'cartons' => 'cartons', 'nominations' => 'nominations',
        'commission_invoice_lines' => 'commission invoices', 'claim_lines' => 'claims', 'order_return_details' => 'returns',
        'purchase_details' => 'purchases',
    ];

    public function create(Request $request)
    {
        $order = new Order(['date' => now()->toDateString(), 'business_model' => 'agency', 'money_path' => 'pass_through', 'tolerance_pct' => 0, 'exchange_rate' => 1]);
        $lines = collect();
        $from = null;

        if ($request->filled('quotation_id')) {
            $offer = Quotation::with('quotationdetail')->find((int) $request->input('quotation_id'));
            if (! $offer) {
                return to_route('admin.quotation.index')->withNotify([['error', __('That price offer was not found.')]]);
            }
            if ($offer->approval_status !== 'Approved' || $offer->status !== 'Active') {
                return to_route('admin.quotation.show', $offer->id)->withNotify([['error', __('Approve the price offer before making an order from it.')]]);
            }
            if (Order::where('quotation_id', $offer->id)->exists()) {
                return to_route('admin.quotation.show', $offer->id)->withNotify([['error', __('An order was already made from this price offer.')]]);
            }
            $order->fill($offer->only('customer_id', 'business_model', 'currency_id', 'exchange_rate', 'incoterm_id', 'payment_term_id') + ['quotation_id' => $offer->id]);
            $order->business_model = $offer->business_model ?: 'agency';
            $lines = $offer->quotationdetail->map(fn ($d) => new OrderDetail([
                'product_id' => $d->product_id, 'style_id' => $d->style_id, 'uom_id' => $d->uom_id, 'qty' => $d->qty, 'price' => $d->price,
                'factory_price' => $d->factory_price, 'remarks' => $d->note,
            ]));
            $from = ['kind' => 'offer', 'name' => $offer->qid ?: '#' . $offer->id, 'id' => $offer->id];
        } elseif ($request->filled('copy_from')) {
            $source = Order::find((int) $request->input('copy_from'));
            if (! $source) {
                return to_route('admin.ordermerch.index')->withNotify([['error', __('That order was not found.')]]);
            }
            $order->fill($source->only(array_merge(['customer_id', 'note'], OrderMerch::HEADER_FIELDS)));
            $lines = $source->orderdetail()->orderBy('id')->get()->map(fn ($l) => new OrderDetail($l->only(
                'product_id', 'style_id', 'color_id', 'uom_id', 'qty', 'price', 'factory_id', 'factory_price', 'remarks'
            )));
            $from = ['kind' => 'copy', 'name' => $source->oid ?: '#' . $source->id, 'id' => $source->id];
        }

        return view('admin.merchandising.orders.entry', $this->formData($order, $lines) + ['from' => $from]);
    }

    public function store(Request $request)
    {
        $order = new Order();
        $data = $this->validated($request, $order, true);

        $order = DB::transaction(function () use ($request, $data) {
            $buyer = User::findOrFail($data['customer_id']);
            $order = new Order(collect($data)->only(array_merge(['customer_id', 'date', 'po_number', 'po_date', 'note'], OrderMerch::HEADER_FIELDS))->all() + [
                'status' => 'Active', 'order_status' => 'Draft', 'entry_id' => auth('admin')->id(), 'revision' => 0,
                'discount_type' => 'Fixed', 'vat_type' => 'Fixed', 'ait_type' => 'Fixed', 'discount' => 0, 'vat' => 0, 'ait' => 0,
                'discount_amount' => 0, 'vat_amount' => 0, 'ait_amount' => 0, 'purchase_amount' => 0, 'previous_due' => 0,
                'return_amount' => 0, 'return_purchase_amount' => 0, 'payment_status' => 'Unpaid',
            ]);
            if ($request->filled('quotation_id')) {
                $offer = Quotation::whereKey((int) $request->input('quotation_id'))->lockForUpdate()->first();
                if ($offer && $offer->approval_status === 'Approved' && $offer->status === 'Active'
                    && (int) $offer->customer_id === (int) $buyer->id && ! Order::where('quotation_id', $offer->id)->exists()) {
                    $order->quotation_id = $offer->id;
                }
            }
            $order->save();
            $order->oid = 'ORD-' . ($buyer->short_company_name ?: $buyer->code ?: $buyer->id) . '-' . date('Y', strtotime($order->date)) . '-' . $order->id;
            $order->save();

            $this->saveLines($order, $data['rows']);
            Audit::record('created', $order, null, ['from' => $request->filled('copy_from') ? 'copy of order #' . (int) $request->input('copy_from') : ($order->quotation_id ? 'price offer #' . $order->quotation_id : 'new')]);

            return $order;
        });

        return to_route('admin.ordermerch.show', $order->id)->withNotify([['success', __('Order saved as Draft. Check its terms, then confirm it.')]]);
    }

    public function edit(Order $order)
    {
        $this->assertOpen($order);
        $lines = $order->orderdetail()->orderBy('id')->get();

        return view('admin.merchandising.orders.entry', $this->formData($order, $lines) + ['from' => null]);
    }

    public function update(Request $request, Order $order)
    {
        $this->assertOpen($order);
        $data = $this->validated($request, $order, false);
        $before = OrderMerch::isConfirmed($order) ? OrderMerch::snapshot($order) : null;

        DB::transaction(function () use ($order, $data) {
            $order->fill(collect($data)->only(['customer_id', 'date', 'po_number', 'po_date', 'note'])->all() + ['edit_id' => auth('admin')->id(), 'edit_at' => now()])->save();
            $this->saveLines($order, $data['rows']);
        });

        if ($before) {
            OrderMerch::recordRevision($order, $before, $data['reason']);
        }

        return to_route('admin.ordermerch.show', $order->id)->withNotify([['success', __('Order updated.')]]);
    }

    // ------------------------------------------------------------------

    private function assertOpen(Order $order): void
    {
        if (in_array(OrderMerch::status($order), ['Shipped', 'Closed', 'Cancelled'], true)) {
            abort(redirect()->route('admin.ordermerch.show', $order->id)->withNotify([['error', __('This order is :status, so it cannot be changed.', ['status' => strtolower(__(OrderMerch::status($order)))])]]));
        }
    }

    /** Header and lines, checked; empty rows are dropped before checking. */
    private function validated(Request $request, Order $order, bool $creating): array
    {
        $rows = collect((array) $request->input('rows', []))
            // Keys are kept, so an error is shown on the line it belongs to.
            ->filter(fn ($r) => is_array($r) && collect($r)->except(['id', 'uom_id'])->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())
            ->all();
        $request->merge(['rows' => $rows]);

        $confirmed = OrderMerch::isConfirmed($order);
        $buyerId = (int) ($confirmed ? $order->customer_id : $request->input('customer_id'));
        $existing = $order->exists ? $order->orderdetail()->pluck('id')->all() : [];

        $rules = [
            'customer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer']),
                function ($a, $v, $fail) use ($order, $confirmed) {
                    if ($order->exists && (int) $v !== (int) $order->customer_id && ($confirmed || $this->hasDownstream($order))) {
                        $fail(__('The buyer cannot change once the order is confirmed or has purchase orders or shipments.'));
                    }
                }],
            'date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:' . now()->addYear()->toDateString()],
            'po_number' => ['nullable', 'string', 'max:100'],
            'po_date' => ['nullable', 'date', 'before_or_equal:' . now()->addDays(30)->toDateString()],
            'note' => ['nullable', 'string', 'max:2000'],
            'reason' => [$confirmed ? 'required' : 'nullable', 'string', 'max:191'],
            'rows' => ['required', 'array', 'min:1', 'max:60'],
            'rows.*.id' => ['nullable', 'integer', Rule::in($existing)],
            'rows.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'rows.*.style_id' => ['nullable', 'integer', Rule::exists('styles', 'id')->whereNull('deleted_at')->where('buyer_id', $buyerId ?: 0)],
            'rows.*.color_id' => ['nullable', 'integer', Rule::exists('colors', 'id')->whereNull('deleted_at')],
            'rows.*.uom_id' => ['nullable', 'integer', Rule::exists('uoms', 'id')->whereNull('deleted_at')],
            'rows.*.qty' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'rows.*.price' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'rows.*.factory_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('type', 'factory')],
            'rows.*.factory_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'rows.*.ship_on' => ['nullable', 'date', 'after_or_equal:date'],
            'rows.*.remarks' => ['nullable', 'string', 'max:500'],
        ];
        if ($creating) {
            $rules += [
                'business_model' => ['required', Rule::in(array_keys(OrderMerch::MODELS))],
                'money_path' => ['required', Rule::in(array_keys(OrderMerch::MONEY_PATHS)), function ($a, $v, $fail) use ($request) {
                    if ($request->business_model === 'direct' && $v !== 'pass_through') {
                        $fail(__('A direct export order takes the full payment through the buying house.'));
                    }
                }],
                'season_id' => ['nullable', 'integer', Rule::exists('seasons', 'id')->whereNull('deleted_at')],
                'merchandiser_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
                'currency_id' => ['required', 'integer', Rule::exists('currencies', 'id')->whereNull('deleted_at')],
                'exchange_rate' => ['required', 'numeric', 'min:0.000001', 'max:999999', function ($a, $v, $fail) use ($request) {
                    if (DB::table('currencies')->where('id', $request->currency_id)->value('is_base') && (float) $v !== 1.0) {
                        $fail(__('The base currency always has an exchange rate of 1.'));
                    }
                }],
                'incoterm_id' => ['nullable', 'integer', Rule::exists('incoterms', 'id')->whereNull('deleted_at')],
                'payment_term_id' => ['nullable', 'integer', Rule::exists('payment_terms', 'id')->whereNull('deleted_at')],
                'tolerance_pct' => ['required', 'numeric', 'min:0', 'max:20'],
            ];
        }

        $names = ['customer_id' => 'Buyer', 'po_number' => 'Buyer PO No', 'po_date' => 'PO Date', 'rows' => 'Lines',
            'rows.*.product_id' => 'Product', 'rows.*.style_id' => 'Style', 'rows.*.color_id' => 'Colour', 'rows.*.uom_id' => 'Unit',
            'rows.*.qty' => 'Qty', 'rows.*.price' => 'Buyer Price', 'rows.*.factory_id' => 'Factory', 'rows.*.factory_price' => 'Factory Price',
            'rows.*.ship_on' => 'Ship Date', 'rows.*.remarks' => 'Remarks'] + collect(OrderMerch::HEADER_FIELDS)->mapWithKeys(fn ($f) => [$f => OrderMerch::label($f)])->all();

        $validator = validator($request->all(), $rules, ['rows.required' => __('Add at least one line.')], collect($names)->map(fn ($n) => __($n))->all());
        $validator->after(function ($v) use ($request, $order) {
            $seen = [];
            $colours = DB::table('style_colors')->get(['style_id', 'color_id'])->groupBy('style_id')->map(fn ($g) => $g->pluck('color_id')->map(fn ($c) => (int) $c)->all());
            foreach ((array) $request->input('rows') as $i => $r) {
                $key = implode('/', [(int) ($r['product_id'] ?? 0), (int) ($r['style_id'] ?? 0), (int) ($r['color_id'] ?? 0)]);
                if (isset($seen[$key])) {
                    $v->errors()->add("rows.$i.product_id", __('Line :n repeats the same product, style and colour as line :m.', ['n' => $i + 1, 'm' => $seen[$key] + 1]));
                }
                $seen[$key] = $i;
                if (! empty($r['style_id']) && ! empty($r['color_id']) && ! empty($colours[(int) $r['style_id']]) && ! in_array((int) $r['color_id'], $colours[(int) $r['style_id']], true)) {
                    $v->errors()->add("rows.$i.color_id", __('This colour is not one of the style\'s colours.'));
                }
                if (is_numeric($r['factory_price'] ?? null) && is_numeric($r['price'] ?? null) && (float) $r['factory_price'] > (float) $r['price']) {
                    $v->errors()->add("rows.$i.factory_price", __('The factory price is more than the buyer price.'));
                }
            }
            if ($order->exists) {
                $this->checkLineChanges($v, $order, (array) $request->input('rows'));
            }
        });

        return $validator->validate();
    }

    /** A line used further on is kept, and its quantity does not go under what was already shipped or bought. */
    private function checkLineChanges($v, Order $order, array $rows): void
    {
        $kept = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
        foreach ($order->orderdetail()->get() as $line) {
            if (! in_array((int) $line->id, $kept, true) && ($why = $this->lineUsedBy($line->id))) {
                $v->errors()->add('rows', __('The line for :item cannot be removed: it has :what.', ['item' => $this->lineName($line), 'what' => __($why)]));
            }
        }
        foreach ($rows as $i => $r) {
            if (empty($r['id']) || ! is_numeric($r['qty'] ?? null)) {
                continue;
            }
            foreach (['shipment_lines' => 'shipped', 'factory_po_lines' => 'on factory POs'] as $table => $what) {
                $q = DB::table($table)->where('order_detail_id', (int) $r['id']);
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                $used = (float) $q->sum('qty');
                if ((float) $r['qty'] + 0.0005 < $used) {
                    $v->errors()->add("rows.$i.qty", __('Qty cannot go under the :qty already :what.', ['qty' => rtrim(rtrim(number_format($used, 3, '.', ''), '0'), '.'), 'what' => __($what)]));
                }
            }
        }
    }

    private function lineUsedBy(int $lineId): ?string
    {
        foreach (self::LINE_USERS as $table => $what) {
            $q = DB::table($table)->where('order_detail_id', $lineId);
            if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            if ($q->exists()) {
                return $what;
            }
        }

        return null;
    }

    private function hasDownstream(Order $order): bool
    {
        $ids = $order->orderdetail()->pluck('id');

        return $ids->isNotEmpty() && (DB::table('factory_po_lines')->whereIn('order_detail_id', $ids)->exists()
            || DB::table('shipment_lines')->whereIn('order_detail_id', $ids)->exists());
    }

    private function lineName(OrderDetail $line): string
    {
        return collect([
            $line->style_id ? DB::table('styles')->where('id', $line->style_id)->value('style_no') : null,
            DB::table('products')->where('id', $line->product_id)->value('name'),
        ])->filter()->implode(' · ') ?: '#' . $line->id;
    }

    /** Writes the lines in place (other records point at order_details.id), then the order's figures. */
    private function saveLines(Order $order, array $rows): void
    {
        $existing = $order->orderdetail()->get()->keyBy('id');
        $kept = [];

        foreach ($rows as $r) {
            $line = ! empty($r['id']) ? $existing->get((int) $r['id']) : null;
            $line ??= $order->orderdetail()->make(['entry_id' => auth('admin')->id(), 'purchase_price' => 0, 'purchase_total' => 0, 'paymentstatus' => 'Unpaid', 'status' => 'Active']);
            $qty = (float) $r['qty'];
            $price = (float) $r['price'];
            $line->fill([
                'product_id' => (int) $r['product_id'],
                'style_id' => $r['style_id'] ?? null ?: null,
                'color_id' => $r['color_id'] ?? null ?: null,
                'uom_id' => $r['uom_id'] ?? null ?: null,
                'qty' => $qty,
                'price' => $price,
                'buyer_price' => $price,
                'amount' => round($qty * $price, 2),
                'factory_id' => $r['factory_id'] ?? null ?: null,
                'factory_price' => (float) ($r['factory_price'] ?? 0),
                'ship_on' => $r['ship_on'] ?? null ?: null,
                'remarks' => $r['remarks'] ?? null,
            ]);
            if ($line->exists) {
                $line->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            }
            $line->save();
            $kept[] = (int) $line->id;
        }

        $gone = $existing->reject(fn ($l) => in_array((int) $l->id, $kept, true));
        if ($gone->isNotEmpty()) {
            $gone->each(fn ($l) => Audit::record('deleted', $l, $l->getAttributes(), null));
            // Deleted rows on the merchandising page keep their history against the order, not the line that goes.
            DB::table('order_deliveries')->whereIn('order_detail_id', $gone->pluck('id'))->whereNotNull('deleted_at')->update(['order_detail_id' => null]);
            $order->orderdetail()->whereIn('id', $gone->pluck('id'))->delete();
        }

        $subTotal = round((float) $order->orderdetail()->get(['qty', 'price'])->sum(fn ($l) => (float) $l->qty * (float) $l->price), 2);
        $order->forceFill(['sub_total' => $subTotal, 'totalamount' => $subTotal])->save();
        OrderMerch::refresh($order);
        OrderBalance::refresh($order);
    }

    private function formData(Order $order, $lines): array
    {
        $buyers = DB::table('users')->whereIn('type', ['buyer', 'customer'])->where('status', 1)->orderBy('company_name')->get(['id', 'code', 'company_name', 'type']);
        if ($order->customer_id && ! $buyers->contains('id', $order->customer_id)) {
            $buyers->push(DB::table('users')->where('id', $order->customer_id)->first(['id', 'code', 'company_name', 'type']));
        }

        return [
            'order' => $order,
            'lines' => $lines,
            'buyers' => $buyers,
            'products' => DB::table('products')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'code', 'uom_id']),
            'styles' => DB::table('styles')->whereNull('deleted_at')->orderBy('style_no')->get(['id', 'style_no', 'buyer_id', 'product_id', 'uom_id']),
            'colors' => DB::table('colors')->whereNull('deleted_at')->orderBy('name')->get(['id', 'code', 'name']),
            'styleColors' => DB::table('style_colors')->get(['style_id', 'color_id'])->groupBy('style_id')->map(fn ($g) => $g->pluck('color_id')->map(fn ($c) => (int) $c)->values()),
            'uoms' => DB::table('uoms')->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'name']),
            'factories' => DB::table('users')->where('type', 'factory')->where('status', 1)->orderBy('company_name')->get(['id', 'code', 'company_name']),
            'currencies' => DB::table('currencies')->whereNull('deleted_at')->orderBy('sort')->orderBy('code')->get(['id', 'code', 'name', 'is_base']),
            'incoterms' => DB::table('incoterms')->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'name']),
            'paymentTerms' => DB::table('payment_terms')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']),
            'seasons' => DB::table('seasons')->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'name']),
            'employees' => DB::table('employees')->whereNull('deleted_at')->orderBy('name')->get(['id', 'emp_id', 'name']),
            'confirmed' => OrderMerch::isConfirmed($order),
            'locked' => $order->exists && (OrderMerch::isConfirmed($order) || $this->hasDownstream($order)),
        ];
    }
}
