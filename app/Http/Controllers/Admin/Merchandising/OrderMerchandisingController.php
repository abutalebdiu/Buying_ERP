<?php

namespace App\Http\Controllers\Admin\Merchandising;

use App\Http\Controllers\Controller;
use App\Models\Merchandising\OrderRevision;
use App\Models\Order\Order;
use App\Models\Order\OrderDetail;
use App\Support\Commission;
use App\Support\OrderMerch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Merchandising on an existing sales order (design 7.5).
 *
 * The order itself (customer, products, quantities, prices, VAT, payments) stays on the order
 * screen. This page adds the export side: business model and money path (D02, D04), currency
 * and rate (D06), shipping terms, each line's style, colour and factory, the commission, which
 * is fixed at confirmation (D03), deliveries, size breakdown, T&A plan, commission shares and
 * the revisions of a confirmed order.
 */
class OrderMerchandisingController extends Controller
{
    /** Every order with its merchandising position: the order board. */
    public function index(Request $request)
    {
        $query = Order::query()
            ->with(['customer:id,code,company_name'])
            ->withSum('orderdetail as qty_total', 'qty')
            ->withSum('orderdetail as commission_total', 'commission_amount')
            ->addSelect(['next_ex_factory' => DB::table('order_deliveries')->selectRaw('min(ex_factory_on)')
                ->whereColumn('order_deliveries.order_id', 'orders.id')->whereNull('deleted_at')])
            ->addSelect(['late_tasks' => DB::table('ta_tasks')->selectRaw('count(*)')
                ->whereColumn('ta_tasks.order_id', 'orders.id')->whereNull('deleted_at')
                ->whereNull('actual_on')->where('planned_on', '<', now()->toDateString())])
            ->latest('id');

        if ($request->filled('order_status')) {
            $request->order_status === 'Draft'
                ? $query->where(fn ($q) => $q->where('order_status', 'Draft')->orWhereNull('order_status'))
                : $query->where('order_status', $request->order_status);
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $query->where(fn ($q) => $q->where('oid', 'like', $s)->orWhere('po_number', 'like', $s)->orWhere('invoice_no', 'like', $s));
        }

        return view('admin.merchandising.orders.index', [
            'orders' => $query->paginate(25)->withQueryString(),
            'buyers' => DB::table('users')->whereIn('type', ['buyer', 'customer'])->orderBy('company_name')->get(['id', 'code', 'company_name']),
            'currencies' => DB::table('currencies')->pluck('code', 'id'),
        ]);
    }

    public function show(Order $order)
    {
        $order->load('customer');

        return view('admin.merchandising.orders.show', $this->pageData($order));
    }

    public function edit(Order $order)
    {
        $this->assertOpen($order);

        return view('admin.merchandising.orders.edit', $this->options($order) + ['order' => $order->load('customer')]);
    }

    public function update(Request $request, Order $order)
    {
        $this->assertOpen($order);
        $data = $request->validate($this->headerRules($request, $order), [
            'commission_basis.prohibited_if' => __('A direct export order has no commission; its margin is the buyer price less the factory price.'),
        ], $this->headerNames());

        $before = OrderMerch::snapshot($order);
        DB::transaction(function () use ($order, $data) {
            $order->fill(collect($data)->only(OrderMerch::HEADER_FIELDS)->all());
            if (! $order->commission_basis) {
                $order->commission_rate = 0;
            }
            $order->forceFill(['edit_id' => auth('admin')->id(), 'edit_at' => now()])->save();
            OrderMerch::refresh($order);
        });
        $revision = OrderMerch::isConfirmed($order) ? OrderMerch::recordRevision($order, $before, (string) ($data['reason'] ?? '')) : null;

        return to_route('admin.ordermerch.show', $order->id)->withNotify([['success', $revision
            ? __('Order terms updated and kept as revision :no.', ['no' => $revision->revision])
            : __('Order terms updated.')]]);
    }

    public function editLine(OrderDetail $line)
    {
        $order = $line->order;
        $this->assertOpen($order);

        return view('admin.merchandising.orders.line', $this->options($order) + ['order' => $order->load('customer'), 'line' => $line->load('product')]);
    }

    public function updateLine(Request $request, OrderDetail $line)
    {
        $order = $line->order;
        $this->assertOpen($order);
        $data = $request->validate($this->lineRules($request, $order), [
            'commission_basis.prohibited' => __('A direct export order has no commission; its margin is the buyer price less the factory price.'),
        ], [
            'style_id' => 'Style', 'color_id' => 'Colour', 'uom_id' => 'Unit', 'factory_id' => 'Factory', 'factory_price' => 'Factory Price',
            'commission_basis' => 'Commission Basis', 'commission_rate' => 'Commission Rate', 'ship_on' => 'Ship Date', 'reason' => 'Reason',
        ]);

        $before = OrderMerch::snapshot($order);
        DB::transaction(function () use ($order, $line, $data) {
            $line->fill(collect($data)->only(OrderMerch::LINE_FIELDS)->all());
            if (! $line->commission_basis) {
                $line->commission_rate = 0;
            }
            $line->forceFill(['edit_id' => auth('admin')->id(), 'edit_at' => now()])->save();
            OrderMerch::refresh($order);
        });
        $revision = OrderMerch::isConfirmed($order) ? OrderMerch::recordRevision($order, $before, (string) ($data['reason'] ?? '')) : null;

        return to_route('admin.ordermerch.show', $order->id)->withNotify([['success', $revision
            ? __('Line updated and kept as revision :no.', ['no' => $revision->revision])
            : __('Line updated.')]]);
    }

    /**
     * Confirming fixes the order: every line must say which style and factory it is, and on a
     * commission order the commission is settled now and copied onto the order and its lines (D03).
     * A line's own terms win, then the order's, then the buyer's agreement for that line's style.
     */
    public function confirm(Order $order)
    {
        if (OrderMerch::status($order) !== 'Draft') {
            return back()->withNotify([['error', __('Only a draft order can be confirmed.')]]);
        }

        $errors = [];
        $lines = $order->orderdetail()->get();
        if ($lines->isEmpty()) {
            $errors[] = __('The order has no lines.');
        }
        if (! $order->currency_id || (float) $order->exchange_rate <= 0) {
            $errors[] = __('Set the order currency and exchange rate.');
        }
        foreach ($lines as $i => $line) {
            if (! $line->style_id || ! $line->factory_id) {
                $errors[] = __('Line :no needs its style and factory.', ['no' => $i + 1]);
            }
        }

        $agency = ($order->business_model ?: 'agency') === 'agency';
        $orderTyped = (bool) $order->commission_basis;
        $resolved = [];
        if ($agency && ! $errors) {
            $totalQty = (float) $lines->sum('qty');
            if (! $orderTyped) {
                $terms = Commission::resolve($order->customer_id, $lines->first()->style_id, $totalQty, $order->date);
                if ($terms) {
                    $resolved['order'] = $terms;
                }
            }
            foreach ($lines as $i => $line) {
                if ($line->commission_basis) {
                    continue;
                }
                $terms = $orderTyped ? null : Commission::resolve($order->customer_id, $line->style_id, $line->qty, $order->date, $line->factory_id);
                if (! $terms && ! $orderTyped && empty($resolved['order'])) {
                    $errors[] = __('Line :no has no commission: set it on the line or the order, or give the buyer a commission agreement.', ['no' => $i + 1]);
                }
                $resolved[$line->id] = $terms;
            }
        }

        if ($errors) {
            return back()->withNotify(collect($errors)->map(fn ($e) => ['error', $e])->all());
        }

        DB::transaction(function () use ($order, $lines, $agency, $orderTyped, $resolved) {
            if ($agency && ! $orderTyped && ! empty($resolved['order'])) {
                $order->fill([
                    'commission_basis' => $resolved['order']['basis'],
                    'commission_rate' => $resolved['order']['rate'],
                    'commission_agreement_id' => $order->commission_agreement_id ?: $resolved['order']['agreement']->id,
                ]);
            }
            foreach ($lines as $line) {
                if ($agency && ! $line->commission_basis) {
                    $terms = $resolved[$line->id] ?? null;
                    $line->forceFill([
                        'commission_basis' => $terms['basis'] ?? $order->commission_basis,
                        'commission_rate' => $terms['rate'] ?? $order->commission_rate,
                    ])->save();
                }
                if (! $agency && $line->commission_basis) {
                    $line->forceFill(['commission_basis' => null, 'commission_rate' => 0])->save();
                }
            }
            $order->forceFill([
                'order_status' => 'Confirmed', 'confirmed_at' => now(), 'confirmed_by' => auth('admin')->id(), 'revision' => 0,
                'business_model' => $order->business_model ?: 'agency', 'money_path' => $order->money_path ?: 'pass_through',
            ])->save();
            OrderMerch::refresh($order);
        });

        return back()->withNotify([['success', __('Order confirmed. Its commission is now fixed; later changes are kept as revisions.')]]);
    }

    public function status(Request $request, Order $order)
    {
        $from = OrderMerch::status($order);
        $data = $request->validate([
            'to' => ['required', Rule::in(OrderMerch::STATUSES[$from] ?? [])],
            'reason' => ['nullable', 'required_if:to,Cancelled', 'string', 'max:191'],
        ], ['to.in' => __('An order that is :from cannot be moved to that status.', ['from' => strtolower(__($from))])], ['to' => 'Status', 'reason' => 'Reason']);

        $old = ['order_status' => $from];
        $order->forceFill(['order_status' => $data['to'], 'edit_id' => auth('admin')->id(), 'edit_at' => now()])->save();
        \App\Lib\Audit::record('updated', $order, $old, ['order_status' => $data['to'], 'reason' => $data['reason'] ?? null]);

        return back()->withNotify([['success', __('Order is now :status.', ['status' => strtolower(__($data['to']))])]]);
    }

    /** Lays out the T&A plan from a template: each task's date is counted from the order date, confirmation or first ex-factory. */
    public function taPlan(Request $request, Order $order)
    {
        $this->assertOpen($order);
        $data = $request->validate([
            'ta_template_id' => ['required', 'integer', Rule::exists('ta_templates', 'id')->whereNull('deleted_at')->where('status', 'Active')],
        ], [], ['ta_template_id' => 'T&A Template']);

        if (DB::table('ta_tasks')->where('order_id', $order->id)->whereNull('deleted_at')->exists()) {
            throw ValidationException::withMessages(['ta_template_id' => __('This order already has a T&A plan. Change its tasks one by one, or delete them first.')]);
        }

        $tasks = DB::table('ta_template_tasks')->where('ta_template_id', $data['ta_template_id'])->orderBy('sort')->orderBy('id')->get();
        if ($tasks->isEmpty()) {
            throw ValidationException::withMessages(['ta_template_id' => __('This template has no tasks yet.')]);
        }

        $bases = [
            'order_date' => $order->date ? Carbon::parse($order->date) : null,
            'confirmed_on' => $order->confirmed_at ? Carbon::parse($order->confirmed_at) : null,
            'ex_factory' => ($d = DB::table('order_deliveries')->where('order_id', $order->id)->whereNull('deleted_at')->min('ex_factory_on')) ? Carbon::parse($d) : null,
        ];
        $missing = $tasks->pluck('base')->unique()->filter(fn ($b) => empty($bases[$b]));
        if ($missing->isNotEmpty()) {
            $words = ['order_date' => __('the order date'), 'confirmed_on' => __('order confirmation'), 'ex_factory' => __('a delivery with an ex-factory date')];
            throw ValidationException::withMessages(['ta_template_id' => __('This template counts from :what, which the order does not have yet.', [
                'what' => $missing->map(fn ($b) => $words[$b] ?? $b)->implode(', '),
            ])]);
        }

        DB::transaction(function () use ($tasks, $bases, $order) {
            foreach ($tasks as $task) {
                \App\Models\Merchandising\TaTask::create([
                    'order_id' => $order->id, 'ta_template_task_id' => $task->id, 'name' => $task->name,
                    'planned_on' => $bases[$task->base ?? '']->copy()->addDays((int) $task->offset_days)->toDateString(),
                    'status' => 'Active', 'entry_id' => auth('admin')->id(),
                ]);
            }
        });

        return back()->withNotify([['success', __(':count T&A tasks planned.', ['count' => $tasks->count()])]]);
    }

    public function revision(OrderRevision $revision)
    {
        return view('admin.merchandising.orders.revision', [
            'revision' => $revision->load('order.customer', 'entryuser', 'approver'),
            'changes' => OrderMerch::differences($revision->before ?? [], $revision->after ?? []),
        ]);
    }

    /** A second person approves a change to a confirmed order; whoever made it cannot. */
    public function approveRevision(OrderRevision $revision)
    {
        if ($revision->approved_by) {
            return back()->withNotify([['info', __('This revision is already approved.')]]);
        }
        if ((int) $revision->entry_id === (int) auth('admin')->id()) {
            return back()->withNotify([['error', __('Someone other than the person who made this change has to approve it.')]]);
        }
        $revision->forceFill(['approved_by' => auth('admin')->id(), 'edit_id' => auth('admin')->id()])->save();

        return back()->withNotify([['success', __('Revision :no approved.', ['no' => $revision->revision])]]);
    }

    // ------------------------------------------------------------------ helpers

    private function assertOpen(Order $order): void
    {
        if (in_array(OrderMerch::status($order), ['Closed', 'Cancelled'], true)) {
            abort(redirect()->route('admin.ordermerch.show', $order->id)->withNotify([['error', __('This order is :status, so it cannot be changed.', ['status' => strtolower(__(OrderMerch::status($order)))])]]));
        }
    }

    private function headerRules(Request $request, Order $order): array
    {
        $buyer = $order->customer_id ?: 0;

        return [
            'business_model' => ['required', Rule::in(array_keys(OrderMerch::MODELS))],
            'money_path' => ['required', Rule::in(array_keys(OrderMerch::MONEY_PATHS)), function ($attr, $value, $fail) use ($request) {
                if ($request->business_model === 'direct' && $value !== 'pass_through') {
                    $fail(__('A direct export order takes the full payment through the buying house.'));
                }
            }],
            'season_id' => ['nullable', 'integer', Rule::exists('seasons', 'id')->whereNull('deleted_at')],
            'buyer_brand_id' => ['nullable', 'integer', Rule::exists('buyer_brands', 'id')->whereNull('deleted_at')->where('buyer_id', $buyer)],
            'merchandiser_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'currency_id' => ['required', 'integer', Rule::exists('currencies', 'id')->whereNull('deleted_at')],
            'exchange_rate' => ['required', 'numeric', 'min:0.000001', 'max:999999', function ($attr, $value, $fail) use ($request) {
                $base = DB::table('currencies')->where('id', $request->currency_id)->value('is_base');
                if ($base && (float) $value !== 1.0) {
                    $fail(__('The base currency always has an exchange rate of 1.'));
                }
            }],
            'incoterm_id' => ['nullable', 'integer', Rule::exists('incoterms', 'id')->whereNull('deleted_at')],
            'payment_term_id' => ['nullable', 'integer', Rule::exists('payment_terms', 'id')->whereNull('deleted_at')],
            'loading_port_id' => ['nullable', 'integer', Rule::exists('ports', 'id')->whereNull('deleted_at')],
            'destination_port_id' => ['nullable', 'integer', Rule::exists('ports', 'id')->whereNull('deleted_at'), 'different:loading_port_id'],
            'ship_mode' => ['nullable', Rule::in(array_keys(OrderMerch::SHIP_MODES))],
            'tolerance_pct' => ['required', 'numeric', 'min:0', 'max:20'],
            'commission_agreement_id' => ['nullable', 'integer', Rule::exists('commission_agreements', 'id')->whereNull('deleted_at')->where('buyer_id', $buyer)],
            'commission_basis' => ['nullable', Rule::in(array_keys(Commission::BASES)), 'prohibited_if:business_model,direct'],
            'commission_rate' => ['nullable', 'required_with:commission_basis', 'numeric', 'min:0', Commission::rateLimitRule($request->commission_basis)],
            'reason' => [OrderMerch::isConfirmed($order) ? 'required' : 'nullable', 'string', 'max:191'],
        ];
    }

    private function headerNames(): array
    {
        return collect(OrderMerch::HEADER_FIELDS)->mapWithKeys(fn ($f) => [$f => OrderMerch::label($f)])->all() + ['reason' => 'Reason'];
    }

    private function lineRules(Request $request, Order $order): array
    {
        return [
            'style_id' => ['nullable', 'integer', Rule::exists('styles', 'id')->whereNull('deleted_at')->where('buyer_id', $order->customer_id ?: 0)],
            'color_id' => ['nullable', 'integer', Rule::exists('colors', 'id')->whereNull('deleted_at'), function ($attr, $value, $fail) use ($request) {
                $colours = DB::table('style_colors')->where('style_id', $request->style_id ?: 0)->pluck('color_id');
                if ($colours->isNotEmpty() && ! $colours->contains((int) $value)) {
                    $fail(__('This colour is not one of the style\'s colours.'));
                }
            }],
            'uom_id' => ['nullable', 'integer', Rule::exists('uoms', 'id')->whereNull('deleted_at')],
            'factory_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('type', 'factory')],
            'factory_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'commission_basis' => ['nullable', Rule::in(array_keys(Commission::BASES)), ...(($order->business_model ?: 'agency') === 'direct' ? ['prohibited'] : [])],
            'commission_rate' => ['nullable', 'required_with:commission_basis', 'numeric', 'min:0', Commission::rateLimitRule($request->commission_basis)],
            'ship_on' => ['nullable', 'date', ...($order->date ? ['after_or_equal:' . Carbon::parse($order->date)->toDateString()] : [])],
            'reason' => [OrderMerch::isConfirmed($order) ? 'required' : 'nullable', 'string', 'max:191'],
        ];
    }

    private function options(Order $order): array
    {
        $buyer = $order->customer_id ?: 0;

        return [
            'seasons' => DB::table('seasons')->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'name']),
            'brands' => DB::table('buyer_brands')->whereNull('deleted_at')->where('buyer_id', $buyer)->orderBy('name')->get(['id', 'name']),
            'employees' => DB::table('employees')->whereNull('deleted_at')->orderBy('name')->get(['id', 'emp_id', 'name']),
            'currencies' => DB::table('currencies')->whereNull('deleted_at')->orderBy('sort')->orderBy('code')->get(['id', 'code', 'name', 'is_base']),
            'incoterms' => DB::table('incoterms')->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'name']),
            'paymentTerms' => DB::table('payment_terms')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']),
            'ports' => DB::table('ports')->whereNull('deleted_at')->orderBy('name')->get(['id', 'code', 'name']),
            'agreements' => DB::table('commission_agreements')->whereNull('deleted_at')->where('buyer_id', $buyer)->orderByDesc('valid_from')->get(['id', 'code', 'basis', 'rate']),
            'styles' => DB::table('styles')->whereNull('deleted_at')->where('buyer_id', $buyer)->orderBy('style_no')->get(['id', 'style_no']),
            'colors' => DB::table('colors')->whereNull('deleted_at')->orderBy('name')->get(['id', 'code', 'name']),
            'styleColors' => DB::table('style_colors')->get(['style_id', 'color_id'])->groupBy('style_id')->map(fn ($g) => $g->pluck('color_id')),
            'uoms' => DB::table('uoms')->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'name']),
            'factories' => DB::table('users')->where('type', 'factory')->orderBy('company_name')->get(['id', 'code', 'company_name']),
        ];
    }

    private function pageData(Order $order): array
    {
        $lines = OrderDetail::with('product:id,name,code')->where('order_id', $order->id)->orderBy('id')->get();
        $ids = $lines->pluck('id');
        $names = fn ($table, $col, $ids) => DB::table($table)->whereIn('id', collect($ids)->filter()->unique())->pluck($col, 'id');

        $subTotal = (float) $lines->sum(fn ($l) => (float) $l->price * (float) $l->qty);
        $factoryTotal = (float) $lines->sum(fn ($l) => (float) $l->factory_price * (float) $l->qty);
        $commission = (float) $lines->sum('commission_amount');
        $deliveries = \App\Models\Merchandising\OrderDelivery::where('order_id', $order->id)->orderBy('delivery_no')->get();
        $breakdowns = \App\Models\Merchandising\OrderSizeBreakdown::whereIn('order_detail_id', $ids)->orderBy('order_detail_id')->orderBy('color_id')->orderBy('size_id')->get();
        $tasks = \App\Models\Merchandising\TaTask::where('order_id', $order->id)->orderBy('planned_on')->orderBy('id')->get();
        $shares = \App\Models\Merchandising\CommissionShare::where('order_id', $order->id)->orderBy('id')->get();
        $revisions = OrderRevision::with('entryuser', 'approver')->where('order_id', $order->id)->orderByDesc('revision')->get();

        return [
            'order' => $order,
            'lines' => $lines,
            'deliveries' => $deliveries,
            'breakdowns' => $breakdowns,
            'tasks' => $tasks,
            'shares' => $shares,
            'revisions' => $revisions,
            'figures' => [
                'qty' => (float) $lines->sum('qty'), 'value' => $subTotal, 'factory' => $factoryTotal, 'commission' => $commission,
                'commission_pct' => $subTotal > 0 ? $commission / $subTotal * 100 : 0, 'base' => $subTotal * (float) ($order->exchange_rate ?: 1),
                'shared' => (float) $shares->sum('amount'), 'warn_pct' => Commission::warnAbovePct(),
                'delivered' => (float) $deliveries->sum('qty'),
            ],
            'templates' => DB::table('ta_templates')->whereNull('deleted_at')->where('status', 'Active')->orderBy('name')->get(['id', 'name', 'business_model']),
            'names' => [
                'styles' => $names('styles', 'style_no', $lines->pluck('style_id')),
                'colors' => $names('colors', 'name', $lines->pluck('color_id')->merge($breakdowns->pluck('color_id'))),
                'sizes' => $names('sizes', 'name', $breakdowns->pluck('size_id')),
                'factories' => $names('users', 'company_name', $lines->pluck('factory_id')),
                'uoms' => $names('uoms', 'code', $lines->pluck('uom_id')),
                'ports' => $names('ports', 'name', $deliveries->pluck('destination_port_id')->merge([$order->loading_port_id, $order->destination_port_id])),
                'employees' => $names('employees', 'name', $tasks->pluck('responsible_id')->merge([$order->merchandiser_id])),
                'delays' => $names('delay_reasons', 'name', $tasks->pluck('delay_reason_id')),
                'currency' => $order->currency_id ? DB::table('currencies')->where('id', $order->currency_id)->value('code') : null,
                'season' => $order->season_id ? DB::table('seasons')->where('id', $order->season_id)->value('code') : null,
                'brand' => $order->buyer_brand_id ? DB::table('buyer_brands')->where('id', $order->buyer_brand_id)->value('name') : null,
                'incoterm' => $order->incoterm_id ? DB::table('incoterms')->where('id', $order->incoterm_id)->value('code') : null,
                'payment_term' => $order->payment_term_id ? DB::table('payment_terms')->where('id', $order->payment_term_id)->value('name') : null,
                'agreement' => $order->commission_agreement_id ? DB::table('commission_agreements')->where('id', $order->commission_agreement_id)->value('code') : null,
                'confirmed_by' => $order->confirmed_by ? DB::table('admins')->where('id', $order->confirmed_by)->value('name') : null,
            ],
        ];
    }
}
