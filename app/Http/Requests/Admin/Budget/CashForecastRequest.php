<?php

namespace App\Http\Requests\Admin\Budget;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Cash Forecasts, built from the column types of `cash_forecasts`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CashForecastRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('cashforecast')?->id;

        return [
            'forecast_on' => ['required', 'date', new \App\Rules\BudgetCheck("forecast_date", $this->all(), $id)],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', new \App\Rules\FinanceCheck("pay_account", $this->all(), $id)],
            'direction' => ['required', Rule::in(array_keys(['in' => 'Money in', 'out' => 'Money out']))],
            'description' => ['required', 'string', 'max:191', 'min:3'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate($this->input("currency_id"))],
            'probability' => ['required', 'numeric', 'min:1', 'max:100'],
            'settled_on' => ['nullable', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'forecast_on' => 'Expected On',
            'account_id' => 'Bank Account (optional)',
            'direction' => 'In or Out',
            'description' => 'What It Is',
            'amount' => 'Amount',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Rate to BDT',
            'probability' => 'Probability (%)',
            'settled_on' => 'Settled On (blank: still expected)',
            'remarks' => 'Remarks',
        ];
    }
}
