<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Stock Transfers, built from the column types of `stock_transfers`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class StockTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('stocktransfer')?->id;

        return [
            'from_warehouse_id' => ['required', 'integer', 'exists:warehouses,id', new \App\Rules\FixedOnceLines('stock_transfers', $this->route('stocktransfer'), 'stock_transfer_lines', 'stock_transfer_id')],
            'to_warehouse_id' => ['required', 'integer', 'exists:warehouses,id', 'different:from_warehouse_id', new \App\Rules\FixedOnceLines('stock_transfers', $this->route('stocktransfer'), 'stock_transfer_lines', 'stock_transfer_id')],
            'transfer_on' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'from_warehouse_id' => 'From Warehouse',
            'to_warehouse_id' => 'To Warehouse',
            'transfer_on' => 'Transfer Date',
            'remarks' => 'Remarks',
        ];
    }
}
