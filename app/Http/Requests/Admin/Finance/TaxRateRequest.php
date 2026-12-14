<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Tax Rates, built from the column types of `tax_rates`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class TaxRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('taxrate')?->id;

        return [
            'tax_type' => ['required', Rule::in(array_keys(['vat' => 'VAT', 'ait' => 'AIT', 'tds' => 'TDS', 'vds' => 'VDS']))],
            'name' => ['required', 'string', 'max:191'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'effective_from' => ['required', 'date', new \App\Rules\FinanceCheck("tax_period", $this->all(), $id)],
            'effective_to' => ['nullable', 'date', ...($this->filled('effective_from') ? ['after_or_equal:effective_from'] : [])],
            'ledger_account_id' => ['nullable', 'integer', Rule::exists('ledger_accounts', 'id')->whereIn('is_group', [0]), new \App\Rules\FinanceCheck("tax_ledger", $this->all(), $id)],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'tax_type' => 'Tax',
            'name' => 'Name',
            'rate' => 'Rate (%)',
            'effective_from' => 'In Force From',
            'effective_to' => 'In Force To',
            'ledger_account_id' => 'Ledger',
        ];
    }
}
