<?php

namespace App\Http\Requests\Admin\Realization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Export Money Received, built from the column types of `realizations`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class RealizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('realization')?->id;

        return [
            'commercial_invoice_id' => ['required', 'integer', 'exists:commercial_invoices,id', new \App\Rules\IncomeCheck("rl_invoice", $this->all(), $id)],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', \Illuminate\Validation\Rule::requiredIf(fn () => ($c = \App\Support\Income::ci($this->input("commercial_invoice_id"))) && \App\Support\Income::ciIsOurs($c))],
            'value_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\IncomeCheck("rl_date", $this->all(), $id)],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate(\App\Support\Income::ci($this->input("commercial_invoice_id"))?->currency_id)],
            'realized_amount' => ['required', 'numeric', 'min:0', new \App\Rules\IncomeCheck("rl_amount", $this->all(), $id)],
            'short_amount' => ['required', 'numeric', 'min:0'],
            'short_reason' => ['nullable', 'string', \Illuminate\Validation\Rule::requiredIf(fn () => (float) $this->input("short_amount") > 0), 'min:5'],
            'bank_charges' => ['required', 'numeric', 'min:0', new \App\Rules\IncomeCheck("rl_charges", $this->all(), $id)],
            'prc_no' => ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ .]{2,39}$/', Rule::unique('realizations', 'prc_no')->whereNull('deleted_at')->ignore($id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'commercial_invoice_id' => 'Commercial Invoice',
            'account_id' => 'Credited to Account',
            'value_on' => 'Value Date',
            'exchange_rate' => 'Rate to BDT',
            'realized_amount' => 'Money Received',
            'short_amount' => 'Short (written off)',
            'short_reason' => 'Why Short',
            'bank_charges' => 'Bank Charges',
            'prc_no' => 'PRC No.',
            'remarks' => 'Remarks',
        ];
    }
}
