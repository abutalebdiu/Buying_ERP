<?php

namespace App\Rules;

use App\Support\Sourcing;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Nominated factories together may not take more of an order line than the line holds. */
class NominationQty implements ValidationRule
{
    public function __construct(private $lineId, private $exceptId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->lineId)) {
            return;
        }
        $lineQty = (float) DB::table('order_details')->where('id', $this->lineId)->value('qty');
        $used = (float) DB::table('nominations')->where('order_detail_id', $this->lineId)->whereNull('deleted_at')
            ->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))->sum('qty');
        $left = round($lineQty - $used, 3);
        if ((float) $value > $left + 0.0005) {
            $fail(__('Only :left more of this order line can be nominated (:total in all).', [
                'left' => Sourcing::qty(max($left, 0)), 'total' => Sourcing::qty($lineQty),
            ]));
        }
    }
}
