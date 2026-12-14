<?php

namespace App\Http\Requests\Admin\Realization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Commission Invoices, built from the column types of `commission_invoices`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CommissionInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('commissioninvoice')?->id;

        return [
            'payer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer', 'factory']), new \App\Rules\IncomeCheck("ci_payer", $this->all(), $id)],
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\IncomeCheck("ci_order", $this->all(), $id)],
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\IncomeCheck("ci_shipment", $this->all(), $id)],
            'invoice_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\IncomeCheck("ci_date", $this->all(), $id)],
            'due_on' => ['nullable', 'date', ...($this->filled('invoice_on') ? ['after_or_equal:invoice_on'] : [])],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'payer_id' => 'Bill To (Payer)',
            'order_id' => 'Order',
            'shipment_id' => 'Shipment',
            'invoice_on' => 'Invoice Date',
            'due_on' => 'Due Date',
            'remarks' => 'Remarks',
        ];
    }
}
