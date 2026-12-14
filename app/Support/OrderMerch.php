<?php

namespace App\Support;

use App\Models\Order\Order;
use App\Models\Order\OrderDetail;
use App\Models\Merchandising\OrderRevision;
use Illuminate\Support\Facades\DB;

/**
 * Merchandising on top of the existing sales order (design 7.5, Decisions Master D02-D04, D06).
 *
 * The order screen keeps selling, billing and collecting as before. These terms sit beside it:
 * which business model, how the money moves, currency and rate, shipping terms, and the
 * commission, which is fixed when the order is confirmed (D03: later setting changes do not
 * touch a confirmed order). A change to a confirmed order is kept as a revision.
 */
class OrderMerch
{
    public const MODELS = ['agency' => 'Buying house commission', 'direct' => 'Direct export'];

    public const MONEY_PATHS = [
        'pass_through' => 'Full payment through buying house',
        'commission_only' => 'Commission only (buyer pays factory direct)',
    ];

    public const SHIP_MODES = ['sea' => 'Sea', 'air' => 'Air', 'sea_air' => 'Sea-air', 'road' => 'Road', 'courier' => 'Courier'];

    /** Where an order can go next. Cancelling is possible until the goods have shipped. */
    public const STATUSES = [
        'Draft' => ['Cancelled'],
        'Confirmed' => ['In production', 'Cancelled'],
        'In production' => ['Shipped', 'Cancelled'],
        'Shipped' => ['Closed'],
        'Closed' => [],
        'Cancelled' => [],
    ];

    public const SHARE_BASES = ['percent' => 'Percent of the order commission', 'per_piece' => 'Per piece', 'fixed' => 'Fixed amount'];

    /** The header fields the merchandising form edits; a revision compares these. */
    public const HEADER_FIELDS = [
        'business_model', 'money_path', 'season_id', 'buyer_brand_id', 'merchandiser_id', 'currency_id', 'exchange_rate',
        'incoterm_id', 'payment_term_id', 'loading_port_id', 'destination_port_id', 'ship_mode', 'tolerance_pct',
        'commission_agreement_id', 'commission_basis', 'commission_rate',
    ];

    public const LINE_FIELDS = ['style_id', 'color_id', 'uom_id', 'factory_id', 'factory_price', 'commission_basis', 'commission_rate', 'ship_on'];

    public static function status(Order $order): string
    {
        return $order->order_status ?: 'Draft';
    }

    public static function isConfirmed(Order $order): bool
    {
        return $order->confirmed_at !== null;
    }

    /** A percent share cannot pass 100; a money share only needs to be sane. */
    public static function shareRateRule(?string $basis): string
    {
        return $basis === 'percent' ? 'max:100' : 'max:999999999';
    }

    /** Commission on one line in the order's currency. per_order is spread over the lines by value. */
    public static function lineCommission(?string $basis, $rate, $price, $qty, float $orderSubTotal): float
    {
        $lineValue = (float) $price * (float) $qty;

        return round(match ($basis) {
            'percent' => $lineValue * (float) $rate / 100,
            'per_piece' => (float) $qty * (float) $rate,
            'per_dozen' => (float) $qty / 12 * (float) $rate,
            'per_order' => $orderSubTotal > 0 ? (float) $rate * $lineValue / $orderSubTotal : 0.0,
            default => 0.0,
        }, 4);
    }

    /** Lines' value at the buyer's price, without VAT, AIT or discount. */
    public static function subTotal(Order $order): float
    {
        return (float) $order->orderdetail()->get(['price', 'qty'])->sum(fn ($l) => (float) $l->price * (float) $l->qty);
    }

    /** The order's commission in its currency: the sum of the lines. */
    public static function commissionTotal(Order $order): float
    {
        return round((float) $order->orderdetail()->sum('commission_amount'), 4);
    }

    /**
     * Brings the stored figures up to date after the lines changed: buyer price, each line's
     * commission from its own basis and rate, and the BDT value. Rates themselves are not changed.
     */
    public static function refresh(Order $order): void
    {
        $lines = $order->orderdetail()->get();
        $subTotal = (float) $lines->sum(fn ($l) => (float) $l->price * (float) $l->qty);
        $agency = ($order->business_model ?: 'agency') === 'agency';

        foreach ($lines as $line) {
            $amount = $agency ? self::lineCommission($line->commission_basis, $line->commission_rate, $line->price, $line->qty, $subTotal) : 0.0;
            $line->forceFill(['buyer_price' => (float) $line->price, 'commission_amount' => $amount]);
            if ($line->isDirty()) {
                $line->saveQuietly();
            }
        }

        $order->forceFill(['base_total' => round($subTotal * (float) ($order->exchange_rate ?: 1), 2)]);
        if ($order->isDirty()) {
            $order->saveQuietly();
        }
    }

    /** What a revision keeps: the merchandising header and each line's quantity, price and terms. */
    public static function snapshot(Order $order): array
    {
        return [
            'order' => $order->only(self::HEADER_FIELDS),
            'lines' => $order->orderdetail()->orderBy('id')->get()->map(fn (OrderDetail $l) => ['id' => $l->id, 'product_id' => $l->product_id, 'qty' => (float) $l->qty, 'price' => (float) $l->price]
                + collect($l->only(self::LINE_FIELDS))->map(fn ($v) => is_numeric($v) ? (float) $v : $v)->all())->all(),
        ];
    }

    /** Keeps a change to a confirmed order as the next revision; nothing is kept when nothing changed. */
    public static function recordRevision(Order $order, array $before, string $reason): ?OrderRevision
    {
        $after = self::snapshot($order->fresh());
        if (json_encode($before) === json_encode($after)) {
            return null;
        }

        return DB::transaction(function () use ($order, $before, $after, $reason) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            $next = (int) $locked->revision + 1;
            $revision = OrderRevision::create([
                'order_id' => $order->id, 'revision' => $next, 'reason' => mb_substr($reason, 0, 191),
                'before' => $before, 'after' => $after, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $locked->forceFill(['revision' => $next])->saveQuietly();

            return $revision;
        });
    }

    /** Field by field, what a revision changed: [[label, before, after], ...]. */
    public static function differences(array $before, array $after): array
    {
        $out = [];
        foreach (self::HEADER_FIELDS as $field) {
            $old = $before['order'][$field] ?? null;
            $new = $after['order'][$field] ?? null;
            if ((string) self::plain($old) !== (string) self::plain($new)) {
                $out[] = [self::label($field), self::show($field, $old), self::show($field, $new)];
            }
        }

        $oldLines = collect($before['lines'] ?? [])->keyBy('id');
        $newLines = collect($after['lines'] ?? [])->keyBy('id');
        foreach ($oldLines->keys()->merge($newLines->keys())->unique() as $id) {
            $o = $oldLines->get($id);
            $n = $newLines->get($id);
            $name = self::lineName($n ?? $o);
            if (! $o || ! $n) {
                $out[] = [$name, $o ? __('On the order') : __('Not there'), $n ? __('Added') : __('Removed')];

                continue;
            }
            foreach (array_merge(['qty', 'price'], self::LINE_FIELDS) as $field) {
                if ((string) self::plain($o[$field] ?? null) !== (string) self::plain($n[$field] ?? null)) {
                    $out[] = [$name . ' · ' . self::label($field), self::show($field, $o[$field] ?? null), self::show($field, $n[$field] ?? null)];
                }
            }
        }

        return $out;
    }

    private static function plain($v)
    {
        return is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 6, '.', ''), '0'), '.') : $v;
    }

    private static function lineName(array $line): string
    {
        $style = ! empty($line['style_id']) ? DB::table('styles')->where('id', $line['style_id'])->value('style_no') : null;

        return $style ?: (string) DB::table('products')->where('id', $line['product_id'] ?? 0)->value('name');
    }

    public static function label(string $field): string
    {
        return [
            'exchange_rate' => 'Exchange rate', 'tolerance_pct' => 'Ship tolerance %', 'commission_agreement_id' => 'Commission agreement',
            'commission_basis' => 'Commission basis', 'commission_rate' => 'Commission rate', 'destination_port_id' => 'Destination port',
            'loading_port_id' => 'Loading port', 'payment_term_id' => 'Payment term', 'buyer_brand_id' => 'Brand', 'merchandiser_id' => 'Merchandiser',
            'ship_on' => 'Ship date', 'factory_price' => 'Factory price', 'factory_id' => 'Factory', 'qty' => 'Qty', 'price' => 'Buyer price',
            'uom_id' => 'Unit', 'color_id' => 'Colour', 'style_id' => 'Style', 'season_id' => 'Season', 'currency_id' => 'Currency',
            'incoterm_id' => 'Incoterm', 'ship_mode' => 'Ship mode', 'money_path' => 'Money path', 'business_model' => 'Business model',
        ][$field] ?? \Illuminate\Support\Str::headline($field);
    }

    /** A stored value as a person reads it (a code instead of an id, a word instead of a key). */
    public static function show(string $field, $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        $lookup = [
            'season_id' => ['seasons', 'code'], 'buyer_brand_id' => ['buyer_brands', 'name'], 'merchandiser_id' => ['employees', 'name'],
            'currency_id' => ['currencies', 'code'], 'incoterm_id' => ['incoterms', 'code'], 'payment_term_id' => ['payment_terms', 'name'],
            'loading_port_id' => ['ports', 'name'], 'destination_port_id' => ['ports', 'name'], 'commission_agreement_id' => ['commission_agreements', 'code'],
            'style_id' => ['styles', 'style_no'], 'color_id' => ['colors', 'name'], 'uom_id' => ['uoms', 'code'], 'factory_id' => ['users', 'company_name'],
        ];
        if (isset($lookup[$field])) {
            [$table, $column] = $lookup[$field];

            return (string) (DB::table($table)->where('id', $value)->value($column) ?? $value);
        }

        return match ($field) {
            'business_model' => __(self::MODELS[$value] ?? $value),
            'money_path' => __(self::MONEY_PATHS[$value] ?? $value),
            'ship_mode' => __(self::SHIP_MODES[$value] ?? $value),
            'commission_basis' => __(Commission::BASES[$value] ?? $value),
            default => (string) self::plain($value),
        };
    }
}
