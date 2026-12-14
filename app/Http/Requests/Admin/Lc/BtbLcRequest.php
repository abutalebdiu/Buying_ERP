<?php

namespace App\Http\Requests\Admin\Lc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for BTB LCs, built from the column types of `btb_lcs`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BtbLcRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('btblc')?->id;

        return [
            'btb_no' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{4,39}$/', Rule::unique('btb_lcs', 'btb_no')->ignore($id)],
            'master_lc_id' => ['nullable', 'integer', 'exists:lcs,id', 'required_without:sales_contract_id', 'prohibits:sales_contract_id', new \App\Rules\LcCheck("btb_base", $this->all(), $id)],
            'sales_contract_id' => ['nullable', 'integer', 'exists:sales_contracts,id', new \App\Rules\LcCheck("btb_base", $this->all(), $id)],
            'supplier_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['supplier', 'factory'])],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', \Illuminate\Validation\Rule::requiredIf(fn () => \App\Support\Lc::ownBase($this->input("master_lc_id"), $this->input("sales_contract_id")))],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate($this->input("currency_id"))],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\BtbEntitlement($this->input("master_lc_id"), $this->input("sales_contract_id"), $this->input("exchange_rate"), $id), new \App\Rules\LcCheck("btb_amount", $this->all(), $id)],
            'margin_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'issued_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\LcCheck("btb_issued", $this->all(), $id)],
            'expires_on' => ['required', 'date', ...($this->filled('issued_on') ? ['after_or_equal:issued_on'] : [])],
            'usance_days' => ['nullable', 'integer', 'min:1', new \App\Rules\LcCheck("btb_usance", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'btb_no' => 'BTB LC No.',
            'master_lc_id' => 'Master LC',
            'sales_contract_id' => 'Sales Contract',
            'supplier_id' => 'Supplier (Beneficiary)',
            'account_id' => 'Our Bank Account',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Rate to BDT',
            'amount' => 'BTB Amount',
            'margin_pct' => 'Margin %',
            'issued_on' => 'Opening Date',
            'expires_on' => 'Expiry Date',
            'usance_days' => 'Usance Days',
            'remarks' => 'Remarks',
        ];
    }
}
