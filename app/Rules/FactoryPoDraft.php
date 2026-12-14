<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * An issued, closed or cancelled factory PO is fixed. With no id given the value is the PO
 * (a PO line's factory_po_id); with an id the rule guards that PO's own edit form.
 */
class FactoryPoDraft implements ValidationRule
{
    public function __construct(private $poId = false)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $id = $this->poId === false ? $value : $this->poId;
        if (! is_numeric($id)) {
            return;
        }
        $stage = DB::table('factory_pos')->where('id', $id)->whereNull('deleted_at')->value('stage');
        if ($stage && $stage !== 'draft') {
            $fail(__('This factory PO is :stage, so it can no longer be changed.', ['stage' => __($stage)]));
        }
    }
}
