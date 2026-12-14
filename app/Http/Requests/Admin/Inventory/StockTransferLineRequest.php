<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Stock Transfer Lines, built from the column types of `stock_transfer_lines`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class StockTransferLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('stocktransferline')?->id;

        return [
            'stock_transfer_id' => ['required', 'integer', 'exists:stock_transfers,id', new \App\Rules\DraftDocument('stock_transfers')],
            'product_id' => ['required', 'integer', 'exists:products,id', Rule::unique('stock_transfer_lines', 'product_id')->where('stock_transfer_id', $this->input('stock_transfer_id'))->where('lot_id', $this->input('lot_id'))->where('bin_id', $this->input('bin_id'))->where('to_bin_id', $this->input('to_bin_id'))->ignore($id)],
            'lot_id' => ['nullable', 'integer', Rule::exists('lots', 'id')->where('product_id', $this->input('product_id'))],
            'bin_id' => ['nullable', 'integer', 'exists:bins,id', new \App\Rules\BinInWarehouse(\Illuminate\Support\Facades\DB::table('stock_transfers')->where('id', $this->input('stock_transfer_id'))->value('from_warehouse_id'))],
            'to_bin_id' => ['nullable', 'integer', 'exists:bins,id', new \App\Rules\BinInWarehouse(\Illuminate\Support\Facades\DB::table('stock_transfers')->where('id', $this->input('stock_transfer_id'))->value('to_warehouse_id'))],
            'qty' => ['required', 'numeric', 'min:0.001', new \App\Rules\StockAvailable('transfer', $this->input('product_id'), \Illuminate\Support\Facades\DB::table('stock_transfers')->where('id', $this->input('stock_transfer_id'))->value('from_warehouse_id'), $this->input('lot_id'), $this->input('bin_id'), $this->input('stock_transfer_id'), $this->route('stocktransferline'))],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'stock_transfer_id' => 'Transfer',
            'product_id' => 'Product',
            'lot_id' => 'Lot',
            'bin_id' => 'From Bin',
            'to_bin_id' => 'To Bin',
            'qty' => 'Qty',
        ];
    }
}
