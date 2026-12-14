<?php

namespace App\Http\Requests\Admin\Lc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Packing Credit & EDF, built from the column types of `export_loans`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ExportLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('exportloan')?->id;

        return [
            'bank_facility_id' => ['required', 'integer', 'exists:bank_facilities,id', new \App\Rules\LcCheck("loan_facility", $this->all(), $id)],
            'lc_id' => ['nullable', 'integer', 'exists:lcs,id', 'required_without:sales_contract_id', 'prohibits:sales_contract_id', new \App\Rules\LcCheck("loan_base", $this->all(), $id)],
            'sales_contract_id' => ['nullable', 'integer', 'exists:sales_contracts,id'],
            'disbursed_on' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\LcCheck("loan_amount", $this->all(), $id)],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate($this->input("currency_id"))],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:30'],
            'due_on' => ['required', 'date', ...($this->filled('disbursed_on') ? ['after_or_equal:disbursed_on'] : [])],
            'adjusted_amount' => ['required', 'numeric', 'lte:amount'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'bank_facility_id' => 'Bank Limit',
            'lc_id' => 'Export LC',
            'sales_contract_id' => 'Sales Contract',
            'disbursed_on' => 'Disbursed On',
            'amount' => 'Loan Amount',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Rate to BDT',
            'interest_rate' => 'Interest %',
            'due_on' => 'Due On',
            'adjusted_amount' => 'Adjusted from Proceeds',
            'remarks' => 'Remarks',
        ];
    }
}
