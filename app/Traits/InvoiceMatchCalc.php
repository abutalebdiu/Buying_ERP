<?php

namespace App\Traits;

use App\Support\Inventory;

/** Three-way match: the GRN value (qty received x cost) against the supplier's bill for the same purchase. */
trait InvoiceMatchCalc
{
    public static function bootInvoiceMatchCalc(): void
    {
        static::saving(function ($m) {
            $m->grn_value = Inventory::grnValue((int) $m->grn_id);
            $m->difference = round((float) $m->bill_amount - (float) $m->grn_value, 2);
            $m->matched_by = $m->matched_by ?: auth('admin')->id();
        });
    }

    public function getMatchedAttribute(): bool
    {
        return abs((float) $this->difference) <= Inventory::matchTolerance();
    }

    public function getMatchLabelAttribute(): string
    {
        return $this->matched ? __('Matched') : __('Difference');
    }
}
