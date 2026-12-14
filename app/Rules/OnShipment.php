<?php

namespace App\Rules;

use App\Support\Export;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * An invoice line or a carton row is for an order line its shipment carries, and together they
 * do not go past what the shipment carries of that line.
 *   new OnShipment('ci', $ciId)                       on the order line
 *   new OnShipment('ci', $ciId, $lineId, $exceptId)   on the qty
 *   new OnShipment('carton', $plId, $lineId, $exceptId, $from, $to)  on pieces per carton
 */
class OnShipment implements ValidationRule
{
    public function __construct(private string $kind, private $parentId, private $lineId = null, private $exceptId = null, private $from = null, private $to = null)
    {
        $this->exceptId = is_object($this->exceptId) ? $this->exceptId->getKey() : $this->exceptId;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $shipmentId = is_numeric($this->parentId)
            ? DB::table($this->kind === 'ci' ? 'commercial_invoices' : 'packing_lists')->where('id', $this->parentId)->value('shipment_id')
            : null;
        if (! $shipmentId || ! is_numeric($value)) {
            return;
        }
        if ($this->lineId === null) {
            if (Export::onShipment((int) $shipmentId, (int) $value) <= 0) {
                $fail(__('The shipment does not carry this order line. Add it to the shipment first.'));
            }

            return;
        }
        if (! is_numeric($this->lineId)) {
            return;
        }
        $carried = Export::onShipment((int) $shipmentId, (int) $this->lineId);
        $except = $this->exceptId ? (int) $this->exceptId : null;
        if ($this->kind === 'ci') {
            $left = round($carried - Export::invoicedQty((int) $shipmentId, (int) $this->lineId, $except), 3);
            $asked = (float) $value;
        } else {
            $left = round($carried - Export::packedQty((int) $shipmentId, (int) $this->lineId, $except), 3);
            $asked = (is_numeric($this->from) && is_numeric($this->to) ? max(0, (int) $this->to - (int) $this->from + 1) : 0) * (float) $value;
        }
        if ($asked > $left + 0.0005) {
            $fail($this->kind === 'ci'
                ? __('Only :left more of this line can be invoiced: the shipment carries :carried.', ['left' => Export::qty(max($left, 0)), 'carried' => Export::qty($carried)])
                : __('These cartons hold :asked pcs, but only :left more of this line can be packed: the shipment carries :carried.', ['asked' => Export::qty($asked), 'left' => Export::qty(max($left, 0)), 'carried' => Export::qty($carried)]));
        }
    }
}
