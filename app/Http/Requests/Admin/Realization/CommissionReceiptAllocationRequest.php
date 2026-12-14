<?php

namespace App\Http\Requests\Admin\Realization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Invoices Paid, built from the column types of `commission_receipt_allocations`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CommissionReceiptAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('commissionreceiptallocation')?->id;

        return [
            'commission_receipt_id' => ['required', 'integer', 'exists:commission_receipts,id'],
            'commission_invoice_id' => ['required', 'integer', 'exists:commission_invoices,id', Rule::unique('commission_receipt_allocations', 'commission_invoice_id')->where('commission_receipt_id', $this->input('commission_receipt_id'))->ignore($id)],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\IncomeCheck("alloc", $this->all(), $id)],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'commission_receipt_id' => 'Money Received',
            'commission_invoice_id' => 'Commission Invoice',
            'amount' => 'Amount Set Against',
        ];
    }
}
