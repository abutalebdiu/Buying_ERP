<?php

namespace App\Traits;

use App\Support\Commission;

/**
 * A cost sheet whose commission basis is left empty takes the terms of the buyer's agreement
 * (and the most specific rule in it) when it is saved. A new sheet starts at revision 0.
 */
trait FillsCommissionFromAgreement
{
    public static function bootFillsCommissionFromAgreement(): void
    {
        static::creating(function ($sheet) {
            $sheet->revision ??= 0;
        });

        static::saving(function ($sheet) {
            if ($sheet->business_model !== 'commission') {
                return;
            }
            if (blank($sheet->commission_basis)) {
                $terms = Commission::resolve($sheet->buyer_id, $sheet->style_id, $sheet->qty);
                if ($terms) {
                    $sheet->commission_basis = $terms['basis'];
                    $sheet->commission_rate = $terms['rate'];
                }
            }
        });
    }
}
