<?php

namespace App\Http\Requests\Admin\Budget;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Budgets, built from the column types of `budgets`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('budget')?->id;

        return [
            'financial_year_id' => ['required', 'integer', Rule::exists('financial_years', 'id')->whereIn('status', ['Open']), new \App\Rules\BudgetCheck("year", $this->all(), $id)],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id', new \App\Rules\BudgetCheck("draft", $this->all(), $id)],
            'cost_center_id' => ['nullable', 'integer', 'exists:cost_centers,id', new \App\Rules\BudgetCheck("cost_center", $this->all(), $id)],
            'name' => ['required', 'string', 'max:191', 'min:3'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'financial_year_id' => 'Financial Year',
            'branch_id' => 'Branch (blank: whole company)',
            'cost_center_id' => 'Cost Center / Department (blank: all)',
            'name' => 'Budget Name',
            'remarks' => 'Remarks',
        ];
    }
}
