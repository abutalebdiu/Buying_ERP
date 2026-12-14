<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Carton numbers in one packing list do not overlap: 1-50 and 40-80 cannot both be there. */
class CartonRange implements ValidationRule
{
    public function __construct(private $packingListId, private $from, private $exceptId = null)
    {
        $this->exceptId = is_object($this->exceptId) ? $this->exceptId->getKey() : $this->exceptId;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->from) || ! is_numeric($this->packingListId)) {
            return;
        }
        $clash = DB::table('cartons')->where('packing_list_id', $this->packingListId)
            ->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))
            ->where('carton_from', '<=', (int) $value)->where('carton_to', '>=', (int) $this->from)
            ->first(['carton_from', 'carton_to']);
        if ($clash) {
            $fail(__('Cartons :a to :b are already on this packing list.', ['a' => $clash->carton_from, 'b' => $clash->carton_to]));
        }
    }
}
