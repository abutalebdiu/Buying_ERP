<?php

namespace App\Rules;

use App\Support\Export;
use App\Support\Lc;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * An order on an export LC: the LC buyer's confirmed order in the LC currency (on the order field);
 * its value within what the order is worth across all LCs, and all orders within the LC amount
 * plus tolerance (on the value field).
 */
class LcOrder implements ValidationRule
{
    public function __construct(private $lcId, private $orderId = null, private $exceptId = null)
    {
        $this->exceptId = is_object($this->exceptId) ? $this->exceptId->getKey() : (is_numeric($this->exceptId) ? (int) $this->exceptId : null);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $lc = Lc::lc($this->lcId);
        if (! $lc || ! is_numeric($value)) {
            return;
        }
        if ($this->orderId === null) {
            $o = DB::table('orders')->whereNull('deleted_at')->where('id', $value)->first(['customer_id', 'order_status', 'currency_id']);
            if (! $o) {
                return;
            }
            if ((int) $o->customer_id !== (int) $lc->buyer_id) {
                $fail(__('This order belongs to another buyer.'));
            } elseif (! in_array($o->order_status ?: 'Draft', Export::SHIP_ORDER_STATUSES, true)) {
                $fail(__('This order is :status. Only a confirmed order goes on an LC.', ['status' => strtolower(__($o->order_status ?: 'Draft'))]));
            } elseif ($o->currency_id && $lc->currency_id && (int) $o->currency_id !== (int) $lc->currency_id) {
                $fail(__('This order is in :o, the LC in :c.', ['o' => Export::currencyCode($o->currency_id), 'c' => Export::currencyCode($lc->currency_id)]));
            }

            return;
        }

        if (is_numeric($this->orderId)) {
            $orderValue = round((float) DB::table('order_details')->whereNull('deleted_at')->where('order_id', $this->orderId)->sum(DB::raw('qty * price')), 4);
            $elsewhere = (float) DB::table('lc_orders as o')->join('lcs as l', 'l.id', '=', 'o.lc_id')->whereNull('l.deleted_at')
                ->where('o.order_id', $this->orderId)->when($this->exceptId, fn ($q) => $q->where('o.id', '!=', $this->exceptId))->sum('o.value');
            if ((float) $value + $elsewhere > $orderValue + 0.005) {
                $fail(__('The order is worth :v and :e of it is on LCs already; :left is left.', ['v' => Export::money($orderValue), 'e' => Export::money($elsewhere), 'left' => Export::money(max(0, $orderValue - $elsewhere))]));

                return;
            }
        }
        $limit = Lc::limit($lc);
        $used = Lc::ordersOnLc((int) $lc->id, $this->exceptId);
        if ($used + (float) $value > $limit + 0.005) {
            $fail(__('The LC is worth :limit with its tolerance; :left is left.', ['limit' => Export::money($limit), 'left' => Export::money(max(0, $limit - $used))]));
        }
    }
}
