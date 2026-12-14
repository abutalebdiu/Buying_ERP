<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** A bin is a place inside one warehouse: the one the goods are in (or go to). */
class BinInWarehouse implements ValidationRule
{
    public function __construct(private mixed $warehouseId)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        if (! DB::table('bins')->whereNull('deleted_at')->where('id', $value)->where('warehouse_id', $this->warehouseId)->exists()) {
            $name = DB::table('warehouses')->where('id', $this->warehouseId)->value('name');
            $fail(__('This bin is not in :warehouse.', ['warehouse' => $name ?: __('the warehouse')]));
        }
    }
}
