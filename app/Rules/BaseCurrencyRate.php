<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** An amount in the base currency (BDT) has an exchange rate of exactly 1. */
class BaseCurrencyRate implements ValidationRule
{
    public function __construct(private $currencyId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->currencyId)) {
            return;
        }
        $c = DB::table('currencies')->where('id', $this->currencyId)->first(['code', 'is_base']);
        if ($c && $c->is_base && abs((float) $value - 1) > 0.0000001) {
            $fail(__('The amount is in :code, the base currency, so the exchange rate is 1.', ['code' => $c->code]));
        }
    }
}
