<?php

namespace App\Rules;

use App\Support\Inventory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Never more received than was bought (purchase line) or booked (material booking), across all GRNs not cancelled. */
class GrnLineQty implements ValidationRule
{
    public function __construct(private mixed $grnId, private mixed $detailId, private mixed $exceptId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->grnId)) {
            return;
        }
        $except = is_object($this->exceptId) ? $this->exceptId->id : $this->exceptId;
        if (is_numeric($this->detailId)) {
            $ordered = (float) DB::table('purchase_details')->where('id', $this->detailId)->value('qty');
            $done = Inventory::received('purchase_detail_id', (int) $this->detailId, $except ? (int) $except : null);
            if ((float) $value > $ordered - $done + 0.0005) {
                $fail(__('At most :max can still be received on this purchase line (bought :ordered, received :done).', [
                    'max' => Inventory::qty(max(0, $ordered - $done)), 'ordered' => Inventory::qty($ordered), 'done' => Inventory::qty($done),
                ]));
            }

            return;
        }
        $booking = DB::table('grns')->where('id', $this->grnId)->value('material_booking_id');
        if ($booking) {
            $booked = (float) DB::table('material_bookings')->where('id', $booking)->value('qty');
            $done = Inventory::received('material_booking_id', (int) $booking, $except ? (int) $except : null);
            if ((float) $value > $booked - $done + 0.0005) {
                $fail(__('At most :max can still be received on this material booking (booked :ordered, received :done).', [
                    'max' => Inventory::qty(max(0, $booked - $done)), 'ordered' => Inventory::qty($booked), 'done' => Inventory::qty($done),
                ]));
            }
        }
    }
}
