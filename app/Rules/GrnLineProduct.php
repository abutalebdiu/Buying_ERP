<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** The product received is the product bought: the purchase line's, or the material booking's. */
class GrnLineProduct implements ValidationRule
{
    public function __construct(private mixed $grnId, private mixed $detailId)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->grnId)) {
            return;
        }
        if (is_numeric($this->detailId)) {
            $p = DB::table('purchase_details')->where('id', $this->detailId)->value('product_id');
            if ($p && (int) $p !== (int) $value) {
                $fail(__('The purchase line is for :name. Receive that product on this line.', ['name' => DB::table('products')->where('id', $p)->value('name')]));
            }

            return;
        }
        $booking = DB::table('grns')->where('id', $this->grnId)->value('material_booking_id');
        if ($booking) {
            $p = DB::table('material_bookings')->where('id', $booking)->value('product_id');
            if ($p && (int) $p !== (int) $value) {
                $fail(__('The material booking is for :name. Receive that product on this line.', ['name' => DB::table('products')->where('id', $p)->value('name')]));
            }
        }
    }
}
