<?php

namespace App\Http\Requests\Admin\Lc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Bank Limits, built from the column types of `bank_facilities`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BankFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('bankfacility')?->id;

        return [
            'bank_name' => ['required', 'string', 'max:191'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'facility_type' => ['required', Rule::in(array_keys(['pc' => 'Packing credit (PC)', 'edf' => 'Export Development Fund (EDF)', 'btb' => 'Back-to-back LC limit', 'fbp' => 'Foreign bill purchase (FBP)', 'od' => 'Overdraft (OD)', 'cc' => 'Cash credit (CC)', 'ltr' => 'Loan against trust receipt (LTR)']))],
            'limit_amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\LcCheck("fac_limit", $this->all(), $id)],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate($this->input("currency_id"))],
            'valid_until' => ['required', 'date', new \App\Rules\LcCheck("fac_valid", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'bank_name' => 'Bank',
            'account_id' => 'Our Bank Account',
            'facility_type' => 'Limit Type',
            'limit_amount' => 'Limit',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Rate to BDT',
            'valid_until' => 'Valid Until',
            'remarks' => 'Remarks',
        ];
    }
}
