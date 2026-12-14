<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for GRN Lines, built from the column types of `grn_lines`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class GrnLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('grnline')?->id;

        return [
            'grn_id' => ['required', 'integer', 'exists:grns,id', new \App\Rules\DraftDocument('grns')],
            'product_id' => ['required', 'integer', 'exists:products,id', new \App\Rules\GrnLineProduct($this->input('grn_id'), $this->input('purchase_detail_id'))],
            'color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'purchase_detail_id' => ['nullable', 'integer', 'exists:purchase_details,id', new \App\Rules\GrnLineSource($this->input('grn_id'))],
            'lot_id' => ['nullable', 'integer', Rule::exists('lots', 'id')->where('product_id', $this->input('product_id'))],
            'bin_id' => ['nullable', 'integer', 'exists:bins,id', new \App\Rules\BinInWarehouse(\Illuminate\Support\Facades\DB::table('grns')->where('id', $this->input('grn_id'))->value('warehouse_id'))],
            'qty' => ['required', 'numeric', 'min:0.001', new \App\Rules\GrnLineQty($this->input('grn_id'), $this->input('purchase_detail_id'), $this->route('grnline'))],
            'uom_id' => ['nullable', 'integer', 'exists:uoms,id'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'grn_id' => 'GRN',
            'product_id' => 'Product',
            'color_id' => 'Colour',
            'purchase_detail_id' => 'Purchase Line',
            'lot_id' => 'Lot',
            'bin_id' => 'Bin',
            'qty' => 'Qty',
            'uom_id' => 'Unit',
            'unit_cost' => 'Unit Cost (BDT)',
        ];
    }
}
