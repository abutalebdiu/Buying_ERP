<?php

namespace App\Traits;

use App\Support\Export;
use Illuminate\Support\Facades\DB;

/**
 * An EXP form (D07): its value is the whole commercial invoice value, agent commission not taken
 * off, in the invoice's currency and rate. The bank submission date (14 days) and the date the money
 * must be home (4 months) count from the shipment's B/L date; both come from settings.
 */
trait ExpFormCalc
{
    public static function bootExpFormCalc(): void
    {
        static::saving(function ($exp) {
            $ci = DB::table('commercial_invoices')->where('id', $exp->commercial_invoice_id)->first(['total', 'currency_id', 'exchange_rate', 'shipment_id']);
            if ($ci) {
                $exp->value = round((float) $ci->total, 4);
                $exp->currency_id = $ci->currency_id;
                $exp->exchange_rate = $ci->exchange_rate ?: 1;
                $exp->shipment_id = $exp->shipment_id ?: $ci->shipment_id;
            }
            $exp->base_amount = round((float) $exp->value * (float) ($exp->exchange_rate ?: 1), 2);
            [$exp->submit_due_on, $exp->repatriation_due_on] = Export::expDueDates($exp->shipment_id);
        });
    }

    /** [key, label, colour, days] for badges: due, overdue, with the bank, money received. */
    public function getExpStateAttribute(): array
    {
        return Export::expState((object) [
            'submitted_on' => $this->submitted_on, 'submit_due_on' => $this->submit_due_on, 'repatriation_due_on' => $this->repatriation_due_on,
            'value' => $this->value, 'commercial_invoice_id' => $this->commercial_invoice_id,
        ]);
    }

    public function getExpStateBadgeAttribute(): string
    {
        [, $label, $color] = $this->exp_state;

        return '<span class="badge bg-' . $color . ($color === 'warning' ? ' text-dark' : '') . '">' . e($label) . '</span>';
    }
}
