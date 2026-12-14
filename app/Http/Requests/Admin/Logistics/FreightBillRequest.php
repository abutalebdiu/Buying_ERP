<?php

namespace App\Http\Requests\Admin\Logistics;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Freight Bills, built from the column types of `freight_bills`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class FreightBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('freightbill')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id'],
            'vendor_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['forwarder', 'cnf', 'transport'])],
            'cost_head_id' => ['required', 'integer', Rule::exists('cost_heads', 'id')->whereIn('group', ['freight', 'other'])],
            'bill_no' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{2,39}$/', Rule::unique('freight_bills', 'bill_no')->where('vendor_id', $this->input('vendor_id'))->whereNull('deleted_at')->ignore($id)],
            'bill_on' => ['required', 'date', 'before_or_equal:today'],
            'due_on' => ['nullable', 'date', ...($this->filled('bill_on') ? ['after_or_equal:bill_on'] : [])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate($this->input("currency_id"))],
            'paid_amount' => ['required', 'numeric', 'min:0', 'lte:amount'],
            'paid_on' => ['nullable', 'date', \Illuminate\Validation\Rule::requiredIf(fn () => (float) $this->input("paid_amount") > 0), 'before_or_equal:today', 'after_or_equal:bill_on'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', \Illuminate\Validation\Rule::requiredIf(fn () => (float) $this->input("paid_amount") > 0), new \App\Rules\FinanceCheck("pay_account", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'vendor_id' => 'Billed By',
            'cost_head_id' => 'Charge',
            'bill_no' => 'Bill No.',
            'bill_on' => 'Bill Date',
            'due_on' => 'Due On',
            'amount' => 'Bill Amount',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
            'paid_amount' => 'Paid',
            'paid_on' => 'Paid On',
            'account_id' => 'Paid From Account',
            'remarks' => 'Remarks',
        ];
    }
}
