<?php

namespace App\Http\Requests\Admin\Quality;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Inspections, built from the column types of `inspections`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class InspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('inspection')?->id;

        return [
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\OrderReadyForQc],
            'order_delivery_id' => ['nullable', 'integer', Rule::exists('order_deliveries', 'id')->where('order_id', $this->input('order_id'))],
            'factory_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory']), new \App\Rules\FactoryHasPo($this->input('order_id'))],
            'type' => ['required', Rule::in(array_keys(['inline' => 'Inline', 'pre_final' => 'Pre-final', 'final' => 'Final'])), new \App\Rules\FinalInspectionAllowed($this->input('order_id'), $this->input('order_delivery_id'), $this->route('inspection')?->id ?? $this->route('inspection'))],
            'inspected_on' => ['required', 'date', 'before_or_equal:today'],
            'inspector_id' => ['required', 'integer', 'exists:employees,id'],
            'third_party_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['inspection', 'lab'])],
            'aql_plan_id' => ['required', 'integer', 'exists:aql_plans,id'],
            'lot_qty' => ['required', 'numeric', 'min:1', new \App\Rules\LotWithinOrder($this->input('order_id'), $this->input('order_delivery_id'))],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'order_id' => 'Order',
            'order_delivery_id' => 'Delivery',
            'factory_id' => 'Factory',
            'type' => 'Type',
            'inspected_on' => 'Inspected On',
            'inspector_id' => 'Inspector',
            'third_party_id' => 'Third-party Inspector',
            'aql_plan_id' => 'AQL Plan',
            'lot_qty' => 'Lot Qty (pcs)',
            'remarks' => 'Inspector Summary',
        ];
    }
}
