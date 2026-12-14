<?php

namespace App\Http\Requests;

use App\Lib\DocumentTerms;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation shared by the quotation and sale-order forms, create and edit. */
class SalesDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route access is already decided by the admin + permission middleware.
        return true;
    }

    public function rules(): array
    {
        // A banned customer cannot be picked, but a document that already
        // belongs to one must stay editable.
        $current = $this->route('order') ?? $this->route('quotation');

        $customer = Rule::exists('users', 'id')->where(function ($query) use ($current) {
            // A buyer (the buying house's customer, design 7.5) takes orders as well as a trading customer.
            $query->whereIn('type', ['customer', 'buyer'])->where(function ($inner) use ($current) {
                $inner->where('status', 1)->orWhere('id', $current?->customer_id ?? 0);
            });
        });

        return [
            'customer_id'    => ['required', $customer],
            'date'           => 'required|date',
            'media'          => 'nullable|string|max:255',
            'reference_id'   => 'nullable|exists:employees,id',
            'invoice_no'     => ['nullable', 'string', 'max:100', Rule::unique('orders', 'invoice_no')->ignore($this->route('order'))],
            'po_number'      => 'nullable|string|max:100',
            'po_date'        => 'nullable|date',
            'note'           => 'nullable|string|max:2000',
            // The link is only kept to an approved quotation of the same customer.
            'quotation_id'   => ['nullable', Rule::exists('quotations', 'id')
                ->where('approval_status', 'Approved')
                ->where('customer_id', (int) $this->input('customer_id'))],

            'items'              => 'required|array|min:1|max:150',
            'items.*.detail_id'  => 'nullable|integer',
            'items.*.product_id' => 'required|distinct|exists:products,id',
            'items.*.qty'        => 'required|numeric|gt:0|max:9999999',
            'items.*.price'      => 'required|numeric|min:0|max:999999999',
            'items.*.note'       => 'nullable|string|max:500',

            'discount_type' => 'required|in:Fixed,Percentage',
            'discount'      => 'nullable|numeric|min:0',
            'vat_type'      => 'required|in:Fixed,Percentage',
            'vat'           => 'nullable|numeric|min:0',
            'ait_type'      => 'required|in:Fixed,Percentage',
            'ait'           => 'nullable|numeric|min:0',
        ] + DocumentTerms::rules('terms') + DocumentTerms::rules('challan_terms');
    }

    public function messages(): array
    {
        return [
            'invoice_no.unique' => 'This invoice number is already used by another order. Leave it blank, or enter a different one.',
            'quotation_id.exists' => 'This order is being created from a quotation: keep the quotation\'s customer, or start a new order instead.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id'        => 'customer',
            'items'              => 'product list',
            'items.*.product_id' => 'product',
            'items.*.qty'        => 'quantity',
            'items.*.price'      => 'price',
            'items.*.note'       => 'item note',
            'terms.*.body'       => 'term text',
            'challan_terms.*.body' => 'challan term text',
            'po_number'          => 'PO number',
            'po_date'            => 'PO date',
        ];
    }
}
