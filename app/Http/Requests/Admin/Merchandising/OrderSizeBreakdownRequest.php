<?php

namespace App\Http\Requests\Admin\Merchandising;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Order Size Breakdowns, built from the column types of `order_size_breakdowns`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class OrderSizeBreakdownRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('ordersizebreakdown')?->id;

        return [
            'order_detail_id' => ['required', 'integer', 'exists:order_details,id'],
            'color_id' => ['required', 'integer', 'exists:colors,id'],
            'size_id' => ['required', 'integer', 'exists:sizes,id', Rule::unique('order_size_breakdowns', 'size_id')->where('order_detail_id', $this->input('order_detail_id'))->where('color_id', $this->input('color_id'))->ignore($id)],
            'qty' => ['required', 'numeric', 'min:1', new \App\Rules\QtyWithinOrder('order_size_breakdowns', null, $this->input('order_detail_id'), $this->route('ordersizebreakdown')?->id ?? $this->route('ordersizebreakdown'))],
            'price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'order_detail_id' => 'Order Line',
            'color_id' => 'Color',
            'size_id' => 'Size',
            'qty' => 'Qty',
            'price' => 'Price',
        ];
    }
}
