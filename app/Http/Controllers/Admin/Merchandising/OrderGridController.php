<?php

namespace App\Http\Controllers\Admin\Merchandising;

use App\Http\Controllers\Controller;
use App\Models\Order\Order;
use App\Models\Order\OrderDetail;
use App\Support\OrderMerch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Faster order entry on the order page:
 *  - a colour x size grid for one order line, saved in one go (replaces that line's breakdown);
 *  - several deliveries (shipment dates) entered at once.
 * The limits are the same as on the one-row screens: a line's breakdown adds up to at most the
 * line's quantity, deliveries to at most the order (or line) quantity plus the ship tolerance.
 */
class OrderGridController extends Controller
{
    public function sizeGrid(Request $request, OrderDetail $line)
    {
        $order = $this->openOrder($line->order);
        $saved = DB::table('order_size_breakdowns')->where('order_detail_id', $line->id)->get();
        $style = $line->style_id ? DB::table('styles')->where('id', $line->style_id)->first() : null;

        // Sizes: the chosen size set, else the style's, else the buyer's first; sizes already saved stay as columns.
        $setId = (int) ($request->query('size_set_id') ?: ($style->size_set_id ?? 0));
        if (! $setId) {
            $setId = (int) DB::table('size_sets')->whereNull('deleted_at')->where('status', 'Active')
                ->where(fn ($q) => $q->where('buyer_id', $order->customer_id)->orWhereNull('buyer_id'))->orderByRaw('buyer_id is null')->orderBy('id')->value('id');
        }
        $setSizes = $setId ? DB::table('size_set_items')->where('size_set_id', $setId)->orderBy('sort')->orderBy('id')->pluck('size_id')->all() : [];
        $extraSizes = array_filter((array) $request->query('add_size', []), 'ctype_digit');
        $sizeIds = collect($setSizes)->merge($saved->pluck('size_id'))->merge($extraSizes)->map(fn ($v) => (int) $v)->filter()->unique()->values();
        $sizes = DB::table('sizes')->whereIn('id', $sizeIds)->get(['id', 'code', 'name', 'sort'])->keyBy('id');
        $sizeIds = $sizeIds->filter(fn ($id) => isset($sizes[$id]))->values();
        if (! $setSizes) {
            $sizeIds = $sizeIds->sortBy(fn ($id) => [$sizes[$id]->sort ?? 0, $id])->values();
        }

        // Colours: the line's colour, the style's colours, colours already saved, and any added here.
        $extraColors = array_filter((array) $request->query('add_color', []), 'ctype_digit');
        $colorIds = collect([$line->color_id])
            ->merge($line->style_id ? DB::table('style_colors')->where('style_id', $line->style_id)->orderBy('id')->pluck('color_id') : [])
            ->merge($saved->pluck('color_id'))->merge($extraColors)->map(fn ($v) => (int) $v)->filter()->unique()->values();
        $colors = DB::table('colors')->whereIn('id', $colorIds)->get(['id', 'code', 'name'])->keyBy('id');
        $colorIds = $colorIds->filter(fn ($id) => isset($colors[$id]))->values();

        $cells = [];
        $prices = [];
        foreach ($saved as $b) {
            $cells[(int) $b->color_id][(int) $b->size_id] = (float) $b->qty;
            $prices[(int) $b->color_id] = (float) $b->price;
        }

        return view('admin.merchandising.orders.sizegrid', [
            'pageTitle' => 'Colour & Size Grid',
            'order' => $order, 'line' => $line->load('product:id,name'), 'style' => $style,
            'sizes' => $sizes, 'sizeIds' => $sizeIds, 'colors' => $colors, 'colorIds' => $colorIds,
            'cells' => $cells, 'prices' => $prices, 'setId' => $setId,
            'sets' => DB::table('size_sets')->whereNull('deleted_at')->where('status', 'Active')->orderBy('name')->pluck('name', 'id'),
            'allSizes' => DB::table('sizes')->whereNull('deleted_at')->where('status', 'Active')->orderBy('sort')->orderBy('id')->get(['id', 'name']),
            'allColors' => DB::table('colors')->whereNull('deleted_at')->where('status', 'Active')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function saveSizeGrid(Request $request, OrderDetail $line)
    {
        $order = $this->openOrder($line->order);
        $data = $request->validate([
            'qty' => ['required', 'array', 'max:60'],
            'qty.*' => ['array', 'max:60'],
            'qty.*.*' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'price' => ['nullable', 'array'],
            'price.*' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'qty.*.*.numeric' => __('Each box takes a number.'),
            'qty.*.*.min' => __('A quantity cannot be below 0.'),
        ]);

        $rows = [];
        foreach ($data['qty'] as $colorId => $bySize) {
            foreach ((array) $bySize as $sizeId => $qty) {
                if ((float) $qty > 0) {
                    $rows[] = ['color_id' => (int) $colorId, 'size_id' => (int) $sizeId, 'qty' => round((float) $qty, 3),
                        'price' => round((float) ($data['price'][$colorId] ?? $line->price), 4)];
                }
            }
        }
        $colorOk = DB::table('colors')->whereNull('deleted_at')->whereIn('id', collect($rows)->pluck('color_id')->unique())->count();
        $sizeOk = DB::table('sizes')->whereNull('deleted_at')->whereIn('id', collect($rows)->pluck('size_id')->unique())->count();
        if ($colorOk !== collect($rows)->pluck('color_id')->unique()->count() || $sizeOk !== collect($rows)->pluck('size_id')->unique()->count()) {
            throw ValidationException::withMessages(['qty' => __('A colour or size in the grid no longer exists. Reload the page.')]);
        }

        $total = round(collect($rows)->sum('qty'), 3);
        if ($total > (float) $line->qty + 0.0005) {
            throw ValidationException::withMessages(['qty' => __('The grid adds up to :t, but this line is for :q. Lower some boxes, or raise the line quantity first.', [
                't' => $this->n($total), 'q' => $this->n($line->qty)])]);
        }

        DB::transaction(function () use ($line, $rows) {
            DB::table('order_size_breakdowns')->where('order_detail_id', $line->id)->delete();
            $now = now();
            foreach ($rows as $r) {
                DB::table('order_size_breakdowns')->insert($r + ['order_detail_id' => $line->id, 'created_at' => $now, 'updated_at' => $now]);
            }
        });
        \App\Lib\Audit::record('updated', $line, null, ['size_grid' => count($rows) . ' boxes, ' . $this->n($total) . ' pcs']);

        $left = round((float) $line->qty - $total, 3);
        $notify[] = ['success', __('Grid saved: :t of :q.', ['t' => $this->n($total), 'q' => $this->n($line->qty)])];
        if ($left > 0) {
            $notify[] = ['info', __(':n still to share out over colours and sizes.', ['n' => $this->n($left)])];
        }

        return to_route('admin.ordermerch.show', $order->id)->withNotify($notify);
    }

    public function deliveries(Order $order)
    {
        $this->openOrder($order);

        return view('admin.merchandising.orders.deliveries', [
            'pageTitle' => 'Add Deliveries',
            'order' => $order->load('customer'),
            'lines' => OrderDetail::where('order_id', $order->id)->orderBy('id')->get(),
            'styles' => DB::table('styles')->pluck('style_no', 'id'),
            'colors' => DB::table('colors')->pluck('name', 'id'),
            'ports' => DB::table('ports')->whereNull('deleted_at')->where('status', 'Active')->orderBy('name')->pluck('name', 'id'),
            'next' => (int) DB::table('order_deliveries')->where('order_id', $order->id)->whereNull('deleted_at')->max('delivery_no') + 1,
            'existing' => DB::table('order_deliveries')->where('order_id', $order->id)->whereNull('deleted_at')->orderBy('delivery_no')->get(),
        ]);
    }

    public function saveDeliveries(Request $request, Order $order)
    {
        $this->openOrder($order);
        $modes = ['sea', 'air', 'sea_air', 'road', 'courier'];
        // Rows left wholly empty are ignored, so the form can offer spare rows.
        // A row counts once it has a date or a quantity; one without a number takes the next free number.
        $next = (int) DB::table('order_deliveries')->where('order_id', $order->id)->whereNull('deleted_at')->max('delivery_no') + 1;
        $rows = collect((array) $request->input('rows', []))
            ->filter(fn ($r) => is_array($r) && collect($r)->only(['ex_factory_on', 'etd', 'qty'])->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())->values();
        $taken = $rows->pluck('delivery_no')->filter()->map(fn ($v) => (int) $v)->all();
        $rows = $rows->map(function ($r) use (&$next, &$taken) {
            if (($r['delivery_no'] ?? '') === '' || $r['delivery_no'] === null) {
                while (in_array($next, $taken, true)) {
                    $next++;
                }
                $r['delivery_no'] = $next;
                $taken[] = $next;
            }

            return $r;
        });
        $request->merge(['rows' => $rows->all()]);

        $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:30'],
            'rows.*.order_detail_id' => ['nullable', 'integer', Rule::exists('order_details', 'id')->where('order_id', $order->id)],
            'rows.*.delivery_no' => ['required', 'integer', 'min:1', 'max:99', 'distinct',
                Rule::unique('order_deliveries', 'delivery_no')->where('order_id', $order->id)->whereNull('deleted_at')],
            'rows.*.ex_factory_on' => ['required', 'date'],
            'rows.*.etd' => ['nullable', 'date'],
            'rows.*.qty' => ['required', 'numeric', 'min:0.001'],
            'rows.*.ship_mode' => ['required', Rule::in($modes)],
            'rows.*.destination_port_id' => ['nullable', 'integer', 'exists:ports,id', new \App\Rules\NotLoadingPort($order->id)],
        ], [
            'rows.required' => __('Fill in at least one delivery.'),
            'rows.*.delivery_no.distinct' => __('Each delivery needs its own number.'),
            'rows.*.delivery_no.unique' => __('This delivery number is already used on this order.'),
        ], [
            'rows.*.order_detail_id' => __('Order Line'), 'rows.*.delivery_no' => __('Delivery No'), 'rows.*.ex_factory_on' => __('Ex Factory On'),
            'rows.*.etd' => __('ETD'), 'rows.*.qty' => __('Qty'), 'rows.*.ship_mode' => __('Ship Mode'), 'rows.*.destination_port_id' => __('Destination Port'),
        ]);

        $errors = [];
        foreach ($rows as $i => $r) {
            if (! empty($r['etd']) && $r['etd'] < $r['ex_factory_on']) {
                $errors["rows.$i.etd"] = __('ETD cannot be before the ex-factory date.');
            }
        }

        // Quantity: each line (and the order as a whole) within its quantity plus the ship tolerance, counting
        // what is already saved and every row of this form together.
        $tol = 1 + (float) $order->tolerance_pct / 100;
        $lineQty = DB::table('order_details')->where('order_id', $order->id)->pluck('qty', 'id');
        $saved = DB::table('order_deliveries')->where('order_id', $order->id)->whereNull('deleted_at')->get(['order_detail_id', 'qty']);
        $byLine = $rows->groupBy(fn ($r) => (int) ($r['order_detail_id'] ?? 0));
        foreach ($byLine as $lineId => $group) {
            if (! $lineId) {
                continue;
            }
            $limit = (float) ($lineQty[$lineId] ?? 0) * $tol;
            $used = (float) $saved->where('order_detail_id', $lineId)->sum('qty') + (float) $group->sum('qty');
            if ($used > $limit + 0.0005) {
                $i = $rows->search(fn ($r) => (int) ($r['order_detail_id'] ?? 0) === $lineId);
                $errors["rows.$i.qty"] = __('Deliveries for this line add up to :u, more than the :l it can take with the ship tolerance.', ['u' => $this->n($used), 'l' => $this->n($limit)]);
            }
        }
        $orderLimit = (float) $lineQty->sum() * $tol;
        $orderUsed = (float) $saved->sum('qty') + (float) $rows->sum('qty');
        if ($orderUsed > $orderLimit + 0.0005) {
            $errors['rows'] = __('All deliveries add up to :u, more than the :l this order can take with the ship tolerance.', ['u' => $this->n($orderUsed), 'l' => $this->n($orderLimit)]);
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($rows, $order) {
            foreach ($rows as $r) {
                \App\Models\Merchandising\OrderDelivery::create([
                    'order_id' => $order->id, 'order_detail_id' => $r['order_detail_id'] ?: null, 'delivery_no' => (int) $r['delivery_no'],
                    'ex_factory_on' => $r['ex_factory_on'], 'etd' => $r['etd'] ?: null, 'qty' => $r['qty'], 'ship_mode' => $r['ship_mode'],
                    'destination_port_id' => $r['destination_port_id'] ?: null, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
                ]);
            }
        });

        return to_route('admin.ordermerch.show', $order->id)->withNotify([['success', __(':n deliveries added.', ['n' => $rows->count()])]]);
    }

    private function openOrder(Order $order): Order
    {
        if (in_array(OrderMerch::status($order), ['Closed', 'Cancelled'], true)) {
            abort(redirect()->route('admin.ordermerch.show', $order->id)->withNotify([['error', __('This order is :status, so it cannot be changed.', ['status' => strtolower(__(OrderMerch::status($order)))])]]));
        }

        return $order;
    }

    private function n($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
    }
}
