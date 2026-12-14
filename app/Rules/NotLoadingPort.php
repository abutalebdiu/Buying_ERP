<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Goods are not shipped to the port they are loaded at. */
class NotLoadingPort implements ValidationRule
{
    public function __construct(private $orderId, private $loadingPortId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $loading = $this->loadingPortId ?? ($this->orderId ? DB::table('orders')->where('id', $this->orderId)->value('loading_port_id') : null);
        if ($value && $loading && (string) $value === (string) $loading) {
            $fail(__('The destination port cannot be the loading port.'));
        }
    }
}
