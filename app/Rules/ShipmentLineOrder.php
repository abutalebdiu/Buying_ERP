<?php

namespace App\Rules;

use App\Support\Export;
use App\Support\OrderMerch;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A shipment carries lines of the shipment's own buyer, from confirmed orders of the same business
 * model, made by the shipment's factory when it names one.
 */
class ShipmentLineOrder implements ValidationRule
{
    public function __construct(private $shipmentId)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $s = is_numeric($this->shipmentId) ? DB::table('shipments')->where('id', $this->shipmentId)->first(['buyer_id', 'factory_id', 'business_model']) : null;
        if (! is_numeric($value) || ! $s) {
            return;
        }
        $l = DB::table('order_details as d')->join('orders as o', 'o.id', '=', 'd.order_id')->where('d.id', $value)
            ->whereNull('d.deleted_at')->whereNull('o.deleted_at')
            ->first(['o.customer_id', 'o.order_status', 'o.business_model', 'd.factory_id']);
        if (! $l) {
            $fail(__('The selected :attribute is invalid.'));

            return;
        }
        if ((int) $l->customer_id !== (int) $s->buyer_id) {
            $fail(__('This order line belongs to another buyer.'));
        } elseif (! in_array($l->order_status ?: 'Draft', Export::SHIP_ORDER_STATUSES, true)) {
            $fail(__('This order is :status. Only a confirmed order can be shipped.', ['status' => strtolower(__($l->order_status ?: 'Draft'))]));
        } elseif ($s->business_model && $l->business_model && $l->business_model !== $s->business_model) {
            $fail(__('This order is :model, the shipment is :ship. Ship them separately.', [
                'model' => strtolower(__(OrderMerch::MODELS[$l->business_model ?? ''] ?? $l->business_model)),
                'ship' => strtolower(__(OrderMerch::MODELS[$s->business_model ?? ''] ?? $s->business_model)),
            ]));
        } elseif ($s->factory_id && $l->factory_id && (int) $l->factory_id !== (int) $s->factory_id) {
            $fail(__('This order line is made by another factory.'));
        }
    }
}
