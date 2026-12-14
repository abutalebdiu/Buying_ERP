<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Production Updates, built from the column types of `production_updates`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ProductionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('productionupdate')?->id;

        return [
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\OrderReadyForSourcing],
            'factory_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory']), new \App\Rules\FactoryHasPo($this->input('order_id'))],
            'report_on' => ['required', 'date', 'before_or_equal:today'],
            'stage' => ['required', Rule::in(array_keys(['cutting' => 'Cutting', 'sewing' => 'Sewing', 'finishing' => 'Finishing', 'packing' => 'Packing']))],
            'color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'qty' => ['required', 'numeric', 'min:1', new \App\Rules\ProductionWithinOrder($this->input('order_id'), $this->input('stage'), $this->route('productionupdate')?->id ?? $this->route('productionupdate'))],
            'defect_qty' => ['required', 'numeric', 'min:0', 'lte:qty'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'order_id' => 'Order',
            'factory_id' => 'Factory',
            'report_on' => 'Report Date',
            'stage' => 'Stage',
            'color_id' => 'Colour',
            'qty' => 'Qty (pcs)',
            'defect_qty' => 'Defects (pcs)',
            'remarks' => 'Remarks',
        ];
    }
}
