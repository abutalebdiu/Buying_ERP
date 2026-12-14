<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Stock Count Lines, built from the column types of `stocktake_lines`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class StocktakeLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('stocktakeline')?->id;

        return [
            'stocktake_id' => ['required', 'integer', 'exists:stocktakes,id', new \App\Rules\DraftDocument('stocktakes')],
            'product_id' => ['required', 'integer', 'exists:products,id', Rule::unique('stocktake_lines', 'product_id')->where('stocktake_id', $this->input('stocktake_id'))->where('lot_id', $this->input('lot_id'))->where('bin_id', $this->input('bin_id'))->ignore($id)],
            'lot_id' => ['nullable', 'integer', Rule::exists('lots', 'id')->where('product_id', $this->input('product_id'))],
            'bin_id' => ['nullable', 'integer', 'exists:bins,id', new \App\Rules\BinInWarehouse(\Illuminate\Support\Facades\DB::table('stocktakes')->where('id', $this->input('stocktake_id'))->value('warehouse_id'))],
            'counted_qty' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'stocktake_id' => 'Stock Count',
            'product_id' => 'Product',
            'lot_id' => 'Lot',
            'bin_id' => 'Bin',
            'counted_qty' => 'Counted Qty',
        ];
    }
}
