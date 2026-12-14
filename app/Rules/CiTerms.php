<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A commercial invoice's currency is its orders' currency; its sales contract or LC is the
 * shipment buyer's, and a contract must still run on the invoice date.
 *   new CiTerms('currency', $shipmentId)
 *   new CiTerms('contract', $shipmentId, $ciDate)
 *   new CiTerms('lc', $shipmentId)
 */
class CiTerms implements ValidationRule
{
    public function __construct(private string $what, private $shipmentId, private $date = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->shipmentId)) {
            return;
        }
        $buyer = DB::table('shipments')->where('id', $this->shipmentId)->value('buyer_id');

        if ($this->what === 'currency') {
            $currencies = DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
                ->join('orders as o', 'o.id', '=', 'd.order_id')->where('l.shipment_id', $this->shipmentId)
                ->whereNotNull('o.currency_id')->distinct()->pluck('o.currency_id');
            if ($currencies->isNotEmpty() && ! $currencies->contains((int) $value)) {
                $fail(__('The orders on this shipment are in :code. Invoice in the same currency.', [
                    'code' => DB::table('currencies')->whereIn('id', $currencies)->pluck('code')->implode(', '),
                ]));
            }

            return;
        }

        $table = $this->what === 'contract' ? 'sales_contracts' : 'lcs';
        $row = DB::table($table)->whereNull('deleted_at')->where('id', $value)->first();
        if (! $row) {
            return;
        }
        if ($buyer && (int) $row->buyer_id !== (int) $buyer) {
            $fail(__('This :what belongs to another buyer.', ['what' => $this->what === 'contract' ? __('sales contract') : __('LC')]));
        } elseif ($this->what === 'contract' && $row->expires_on && $this->date && strtotime((string) $this->date) && $row->expires_on < date('Y-m-d', strtotime((string) $this->date))) {
            $fail(__('This sales contract expired on :date.', ['date' => date('d M Y', strtotime($row->expires_on))]));
        }
    }
}
