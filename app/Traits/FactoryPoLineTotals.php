<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A PO line keeps its PO's total right, and is removed only while the PO is a draft. */
trait FactoryPoLineTotals
{
    public static function bootFactoryPoLineTotals(): void
    {
        static::saving(function ($line) {
            $line->amount = round((float) $line->qty * (float) $line->price, 4);
        });
        static::saved(fn ($line) => $line->refreshPo());
        static::deleting(function ($line) {
            $stage = DB::table('factory_pos')->where('id', $line->factory_po_id)->value('stage');
            if ($stage && $stage !== 'draft') {
                throw ValidationException::withMessages(['qty' => __('This factory PO is :stage, so its lines can no longer change.', ['stage' => __($stage)])]);
            }
        });
        static::deleted(fn ($line) => $line->refreshPo());
    }

    public function refreshPo(): void
    {
        \App\Models\Sourcing\FactoryPo::find($this->factory_po_id)?->refreshTotals();
    }
}
