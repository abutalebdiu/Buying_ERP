<?php

namespace App\Traits;

use App\Support\Sourcing;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A factory PO takes its business model from its order (D02), keeps its total as the sum of its
 * lines with the BDT value beside it (D06), and is fixed once issued: only a draft is deleted.
 */
trait FactoryPoWorkflow
{
    public static function bootFactoryPoWorkflow(): void
    {
        static::saving(function ($po) {
            if ($po->order_id) {
                $po->business_model = DB::table('orders')->where('id', $po->order_id)->value('business_model') ?: $po->business_model;
            }
            $po->stage = $po->stage ?: 'draft';
            $po->base_total = round((float) $po->total * (float) ($po->exchange_rate ?: 1), 2);
        });

        static::deleting(function ($po) {
            if (($po->stage ?: 'draft') !== 'draft') {
                throw ValidationException::withMessages(['stage' => __('An issued factory PO is not deleted. Cancel it instead.')]);
            }
            DB::table('factory_po_lines')->where('factory_po_id', $po->id)->delete();
        });
    }

    public function lines()
    {
        return $this->hasMany(\App\Models\Sourcing\FactoryPoLine::class, 'factory_po_id');
    }

    /** Total = sum of the lines; BDT value = total x rate. */
    public function refreshTotals(): void
    {
        $total = (float) DB::table('factory_po_lines')->where('factory_po_id', $this->id)->sum('amount');
        $this->forceFill(['total' => round($total, 4), 'base_total' => round($total * (float) ($this->exchange_rate ?: 1), 2)])->saveQuietly();
    }

    public function getChildrenLockedAttribute(): bool
    {
        return ($this->stage ?: 'draft') !== 'draft';
    }

    public function getStageLabelAttribute(): string
    {
        return __(Sourcing::STAGE_LABELS[$this->stage ?: 'draft'] ?? $this->stage);
    }
}
