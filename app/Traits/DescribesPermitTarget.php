<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/** What a permit is for, in words: "Shipment: SHP-2026-0001", "Contract: SC-2026-0001", or the company itself. */
trait DescribesPermitTarget
{
    public function getTargetLabelAttribute(): string
    {
        return match ($this->related_type) {
            'shipment' => __('Shipment') . ': ' . (DB::table('shipments')->where('id', $this->related_id)->value('code') ?? '-'),
            'sales_contract' => __('Contract') . ': ' . (DB::table('sales_contracts')->where('id', $this->related_id)->value('code') ?? '-'),
            default => __('Company'),
        };
    }
}
