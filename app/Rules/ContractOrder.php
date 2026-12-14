<?php

namespace App\Rules;

use App\Support\Export;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * An order on a sales contract is the contract buyer's confirmed order in the contract currency;
 * its value is no more than the order's, and all orders together stay inside the contract value
 * plus its tolerance.
 *   new ContractOrder($contractId)                         on order_id
 *   new ContractOrder($contractId, $orderId, $exceptId)    on value
 */
class ContractOrder implements ValidationRule
{
    public function __construct(private $contractId, private $orderId = null, private $exceptId = null)
    {
        $this->exceptId = is_object($this->exceptId) ? $this->exceptId->getKey() : $this->exceptId;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $c = is_numeric($this->contractId) ? DB::table('sales_contracts')->whereNull('deleted_at')->where('id', $this->contractId)->first() : null;
        if (! $c || ! is_numeric($value)) {
            return;
        }
        if ($this->orderId === null) {
            $o = DB::table('orders')->whereNull('deleted_at')->where('id', $value)->first(['customer_id', 'order_status', 'currency_id']);
            if (! $o) {
                return;
            }
            if ((int) $o->customer_id !== (int) $c->buyer_id) {
                $fail(__('This order belongs to another buyer.'));
            } elseif (! in_array($o->order_status ?: 'Draft', Export::SHIP_ORDER_STATUSES, true)) {
                $fail(__('This order is :status. Only a confirmed order goes on a contract.', ['status' => strtolower(__($o->order_status ?: 'Draft'))]));
            } elseif ($o->currency_id && $c->currency_id && (int) $o->currency_id !== (int) $c->currency_id) {
                $fail(__('This order is in :o, the contract in :c.', ['o' => Export::currencyCode($o->currency_id), 'c' => Export::currencyCode($c->currency_id)]));
            }

            return;
        }

        if (is_numeric($this->orderId)) {
            $orderValue = round((float) DB::table('order_details')->whereNull('deleted_at')->where('order_id', $this->orderId)->sum(DB::raw('qty * price')), 4);
            if ((float) $value > $orderValue + 0.005) {
                $fail(__('The order is worth :v only.', ['v' => Export::money($orderValue)]));

                return;
            }
        }
        $limit = (float) $c->value * (1 + (float) $c->tolerance_pct / 100);
        $used = (float) DB::table('sales_contract_orders')->where('sales_contract_id', $c->id)
            ->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))->sum('value');
        if ($used + (float) $value > $limit + 0.005) {
            $fail(__('The contract is worth :limit with its tolerance; :left is left.', ['limit' => Export::money($limit), 'left' => Export::money(max(0, $limit - $used))]));
        }
    }
}
