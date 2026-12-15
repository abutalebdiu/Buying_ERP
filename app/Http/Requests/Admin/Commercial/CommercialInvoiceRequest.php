<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Commercial Invoices, built from the column types of `commercial_invoices`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CommercialInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('commercialinvoice')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen, new \App\Rules\FixedOnceLines('commercial_invoices', $this->route('commercialinvoice'), 'ci_lines', 'commercial_invoice_id')],
            'lc_id' => ['nullable', 'integer', 'exists:lcs,id', new \App\Rules\CiTerms('lc', $this->input('shipment_id'))],
            'sales_contract_id' => ['nullable', 'integer', 'exists:sales_contracts,id', 'prohibits:lc_id', new \App\Rules\CiTerms('contract', $this->input('shipment_id'), $this->input('ci_date'))],
            'ci_date' => ['required', 'date', 'before_or_equal:today'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id', new \App\Rules\CiTerms('currency', $this->input('shipment_id'))],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6'],
            'remarks' => ['nullable', 'string'],
            'origin_statement' => ['nullable', 'boolean'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'lc_id' => 'Export LC',
            'sales_contract_id' => 'Sales Contract',
            'ci_date' => 'Invoice Date',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
            'remarks' => 'Remarks',
            'origin_statement' => 'Statement on origin',
        ];
    }
}
