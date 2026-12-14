<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/** What a commission rule applies to, in words: "Style: HM-TEE-2701", "Category: Knit Tops". */
trait DescribesCommissionScope
{
    public function getScopeLabelAttribute(): string
    {
        return match ($this->scope) {
            'style' => __('Style') . ': ' . (DB::table('styles')->where('id', $this->scope_id)->value('style_no') ?? '-'),
            'product_category' => __('Category') . ': ' . (DB::table('product_categories')->where('id', $this->scope_id)->value('name') ?? '-'),
            default => __('Whole agreement'),
        };
    }
}
