<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Month Locks, built from the column types of `period_locks`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PeriodLockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('periodlock')?->id;

        return [
            'financial_year_id' => ['required', 'integer', 'exists:financial_years,id', new \App\Rules\FinanceCheck("lock_year", $this->all(), $id)],
            'month' => ['required', Rule::in(array_keys(['1' => 'January', '2' => 'February', '3' => 'March', '4' => 'April', '5' => 'May', '6' => 'June', '7' => 'July', '8' => 'August', '9' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'])), Rule::unique('period_locks', 'month')->where('financial_year_id', $this->input('financial_year_id'))->whereNull('deleted_at')->ignore($id), Rule::unique('period_locks', 'month')->where('financial_year_id', $this->input('financial_year_id'))->whereNull('deleted_at')->ignore($id), new \App\Rules\FinanceCheck("lock_month", $this->all(), $id)],
            'remarks' => ['nullable', 'string', 'min:5'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'financial_year_id' => 'Financial Year',
            'month' => 'Month',
            'remarks' => 'Why Locked',
        ];
    }
}
