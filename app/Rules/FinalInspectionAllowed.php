<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * One final inspection at a time for a delivery (or for the whole order when no delivery is chosen):
 * not again once one has passed, not while one is still open, and after a failed one only when its
 * corrective actions are written and closed.
 */
class FinalInspectionAllowed implements ValidationRule
{
    public function __construct(private $orderId, private $deliveryId = null, private $exceptId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== 'final' || ! is_numeric($this->orderId)) {
            return;
        }
        $earlier = DB::table('inspections')->where('order_id', $this->orderId)->where('type', 'final')->whereNull('deleted_at')
            ->when(is_numeric($this->deliveryId), fn ($q) => $q->where('order_delivery_id', $this->deliveryId), fn ($q) => $q->whereNull('order_delivery_id'))
            ->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))
            ->orderByDesc('id')->get(['id', 'code', 'result']);

        if ($open = $earlier->firstWhere('result', null)) {
            $fail(__('Final inspection :code is still open. Finish it first.', ['code' => $open->code]));

            return;
        }
        if ($passed = $earlier->firstWhere('result', 'pass')) {
            $fail(__('This lot already passed final inspection :code.', ['code' => $passed->code]));

            return;
        }
        if ($failed = $earlier->first()) {
            $capas = DB::table('capas')->where('inspection_id', $failed->id)->whereNull('deleted_at');
            if (! (clone $capas)->exists()) {
                $fail(__('Final inspection :code failed. Write its corrective action (CAPA) before inspecting again.', ['code' => $failed->code]));
            } elseif ((clone $capas)->whereNull('closed_on')->exists()) {
                $fail(__('Final inspection :code failed and has corrective actions still open. Close them before inspecting again.', ['code' => $failed->code]));
            }
        }
    }
}
