<?php

namespace App\Http\Requests\Admin\Realization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Commission Received, built from the column types of `commission_receipts`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CommissionReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('commissionreceipt')?->id;

        return [
            'payer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer', 'factory']), new \App\Rules\FixedOnceLines('commission_receipts', $id, 'commission_receipt_allocations', 'commission_receipt_id')],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id', new \App\Rules\FixedOnceLines('commission_receipts', $id, 'commission_receipt_allocations', 'commission_receipt_id')],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate($this->input("currency_id"))],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\IncomeCheck("rc_amount", $this->all(), $id)],
            'bank_charges' => ['required', 'numeric', 'min:0', new \App\Rules\IncomeCheck("rc_charges", $this->all(), $id)],
            'bank_ref' => ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ .]{2,59}$/'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'payer_id' => 'Received From',
            'account_id' => 'Into Bank Account',
            'received_on' => 'Received On',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Rate to BDT',
            'amount' => 'Amount Received',
            'bank_charges' => 'Bank Charges',
            'bank_ref' => 'Bank Ref. / Swift No.',
            'remarks' => 'Remarks',
        ];
    }
}
