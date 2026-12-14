<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for FX Revaluations, built from the column types of `fx_revaluations`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class FxRevaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('fxrevaluation')?->id;

        return [
            'revalued_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\FinanceCheck("fxr_date", $this->all(), $id)],
            'currency_id' => ['required', 'integer', 'exists:currencies,id', new \App\Rules\FinanceCheck("fxr_currency", $this->all(), $id)],
            'rate' => ['required', 'numeric', 'min:1.0E-6'],
            'ledger_account_id' => ['required', 'integer', Rule::exists('ledger_accounts', 'id')->whereIn('is_group', [0])->whereIn('type', ['Asset', 'Liability']), new \App\Rules\FinanceCheck("fxr_ledger", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'revalued_on' => 'Revalue On (month end)',
            'currency_id' => 'Currency',
            'rate' => 'Closing Rate to BDT',
            'ledger_account_id' => 'Ledger',
            'remarks' => 'Remarks',
        ];
    }
}
