<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** A lab test linked to an order is for a style that the order carries. The value is an order id. */
class StyleOnOrder implements ValidationRule
{
    public function __construct(private $styleId)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->styleId)) {
            return;
        }
        $on = DB::table('order_details')->where('order_id', $value)->where('style_id', $this->styleId)->whereNull('deleted_at')->exists();
        if (! $on) {
            $fail(__('This style is not on the chosen order. Choose the order that carries it, or leave the order empty.'));
        }
    }
}
