<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Document Checklist, built from the column types of `doc_checklists`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class DocChecklistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('docchecklist')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen],
            'doc_type' => ['required', Rule::in(array_keys(['commercial_invoice' => 'Commercial invoice', 'packing_list' => 'Packing list', 'bill_of_lading' => 'Bill of lading / AWB', 'certificate_of_origin' => 'Certificate of origin / GSP', 'exp_form' => 'EXP form', 'bill_of_export' => 'Bill of export (customs)', 'bill_of_exchange' => 'Bill of exchange (draft)', 'beneficiary_certificate' => 'Beneficiary certificate', 'inspection_certificate' => 'Inspection certificate', 'insurance' => 'Insurance certificate', 'shipping_advice' => 'Shipping advice', 'other' => 'Other'])), Rule::unique('doc_checklists', 'doc_type')->where('shipment_id', $this->input('shipment_id'))->ignore($id)],
            'required' => ['required', 'boolean'],
            'ready_on' => ['nullable', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:191'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'doc_type' => 'Document',
            'required' => 'Required by Bank',
            'ready_on' => 'Ready On',
            'remarks' => 'Remarks',
        ];
    }
}
