<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Sales Contracts, built from the column types of `sales_contracts`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class SalesContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('salescontract')?->id;

        return [
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer']), new \App\Rules\FixedOnceLines('sales_contracts', $this->route('salescontract'), 'sales_contract_orders', 'sales_contract_id')],
            'contract_on' => ['required', 'date', 'before_or_equal:today'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id', new \App\Rules\FixedOnceLines('sales_contracts', $this->route('salescontract'), 'sales_contract_orders', 'sales_contract_id')],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6'],
            'value' => ['required', 'numeric', 'min:0.01', function ($attribute, $value, $fail) { $id = is_object($this->route('salescontract')) ? $this->route('salescontract')->id : $this->route('salescontract'); $used = $id ? (float) \Illuminate\Support\Facades\DB::table('sales_contract_orders')->where('sales_contract_id', $id)->sum('value') : 0; if (is_numeric($value) && (float) $value * (1 + (float) $this->input('tolerance_pct') / 100) + 0.005 < $used) { $fail(__('The orders on this contract already come to :v.', ['v' => number_format($used, 2)])); } }],
            'tolerance_pct' => ['required', 'numeric', 'min:0', 'max:10'],
            'payment_term_id' => ['nullable', 'integer', 'exists:payment_terms,id'],
            'expires_on' => ['required', 'date', ...($this->filled('contract_on') ? ['after_or_equal:contract_on'] : [])],
            'remarks' => ['nullable', 'string'],
            'ud_no' => ['nullable', 'string', 'max:60'],
            'ud_date' => ['nullable', 'date', 'required_with:ud_no'],
            'ud_amendment' => ['nullable', 'string', 'max:60'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'buyer_id' => 'Buyer',
            'contract_on' => 'Contract Date',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
            'value' => 'Contract Value',
            'tolerance_pct' => 'Tolerance (%)',
            'payment_term_id' => 'Payment Term',
            'expires_on' => 'Expires On',
            'remarks' => 'Remarks',
            'ud_no' => 'UD No.',
            'ud_date' => 'UD Date',
            'ud_amendment' => 'UD Amendment',
        ];
    }
}
