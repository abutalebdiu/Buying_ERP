<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Factory Evaluations, built from the column types of `factory_evaluations`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class FactoryEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('factoryevaluation')?->id;

        return [
            'factory_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory'])],
            'evaluated_on' => ['required', 'date', 'before_or_equal:today'],
            'type' => ['required', Rule::in(array_keys(['initial' => 'Initial (new factory)', 'periodic' => 'Periodic review', 'capacity' => 'Capacity check', 'technical' => 'Technical audit']))],
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'grade' => ['required', Rule::in(array_keys(['A' => 'A - preferred', 'B' => 'B - approved', 'C' => 'C - approved with conditions', 'D' => 'D - not approved']))],
            'capacity_pcs_month' => ['nullable', 'integer', 'min:1'],
            'lines' => ['nullable', 'integer', 'min:1', 'max:999'],
            'valid_until' => ['nullable', 'date', ...($this->filled('evaluated_on') ? ['after_or_equal:evaluated_on'] : [])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'factory_id' => 'Factory',
            'evaluated_on' => 'Evaluated On',
            'type' => 'Evaluation Type',
            'score' => 'Score (out of 100)',
            'grade' => 'Grade',
            'capacity_pcs_month' => 'Capacity (pcs / month)',
            'lines' => 'Sewing Lines',
            'valid_until' => 'Valid Until',
        ];
    }
}
