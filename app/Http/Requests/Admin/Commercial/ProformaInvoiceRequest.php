<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Proforma Invoices, built from the column types of `proforma_invoices`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ProformaInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('proformainvoice')?->id;

        return [
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'order_id' => ['required', 'integer', Rule::exists('orders', 'id')->where('customer_id', $this->input('buyer_id')), function ($attribute, $value, $fail) { if (\Illuminate\Support\Facades\DB::table('orders')->where('id', $value)->value('order_status') === 'Cancelled') { $fail(__('This order is cancelled.')); } }],
            'pi_date' => ['required', 'date', 'before_or_equal:today'],
            'valid_until' => ['nullable', 'date', ...($this->filled('pi_date') ? ['after_or_equal:pi_date'] : []), 'after_or_equal:pi_date'],
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['nullable', 'numeric', 'min:0'],
            'total' => ['nullable', 'numeric', 'min:0'],
            'incoterm_id' => ['nullable', 'integer', 'exists:incoterms,id'],
            'payment_term_id' => ['nullable', 'integer', 'exists:payment_terms,id'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'buyer_id' => 'Buyer',
            'order_id' => 'Order',
            'pi_date' => 'PI Date',
            'valid_until' => 'Valid Until',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
            'total' => 'PI Total',
            'incoterm_id' => 'Incoterm',
            'payment_term_id' => 'Payment Term',
            'remarks' => 'Remarks',
        ];
    }
}
