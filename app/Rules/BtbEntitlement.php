<?php

namespace App\Rules;

use App\Support\Export;
use App\Support\Lc;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A back-to-back LC stays within its entitlement (Bangladesh Bank): all BTB LCs against one master
 * LC come to no more than the set percent (setting lc.btb_max_pct) of its net FOB, that is the LC
 * value less freight, insurance and commission. Against a sales contract the contract value is used.
 * Compared in BDT, so a BTB LC may be in another currency than its master LC.
 */
class BtbEntitlement implements ValidationRule
{
    public function __construct(private $lcId, private $contractId, private $rate, private $exceptId = null)
    {
        $this->exceptId = is_object($this->exceptId) ? $this->exceptId->getKey() : (is_numeric($this->exceptId) ? (int) $this->exceptId : null);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->rate) || (float) $this->rate <= 0) {
            return;
        }
        $pct = Lc::btbMaxPct();
        if ($lc = Lc::lc($this->lcId)) {
            $entitled = Lc::btbEntitlement($lc);
            $used = Lc::btbUsed((int) $lc->id, null, $this->exceptId);
            $basis = __('net FOB :v', ['v' => Export::currencyCode($lc->currency_id) . ' ' . Export::money(Lc::netFob($lc))]);
        } elseif (is_numeric($this->contractId) && ($c = DB::table('sales_contracts')->whereNull('deleted_at')->where('id', $this->contractId)->first())) {
            $entitled = round((float) $c->value * $pct / 100 * (float) $c->exchange_rate, 2);
            $used = Lc::btbUsed(null, (int) $c->id, $this->exceptId);
            $basis = __('contract value :v', ['v' => Export::currencyCode($c->currency_id) . ' ' . Export::money($c->value)]);
        } else {
            return;
        }
        $this_ = round((float) $value * (float) $this->rate, 2);
        if ($used + $this_ > $entitled + 0.005) {
            $fail(__('Back-to-back LCs may come to :p% of the :basis, that is BDT :e. BDT :u is opened already, so BDT :left is left.', [
                'p' => rtrim(rtrim(number_format($pct, 2), '0'), '.'), 'basis' => $basis, 'e' => Export::money($entitled),
                'u' => Export::money($used), 'left' => Export::money(max(0, $entitled - $used)),
            ]));
        }
    }
}
