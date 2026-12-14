<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for EXP Forms, built from the column types of `exp_forms`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ExpFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('expform')?->id;

        return [
            'exp_no' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{4,39}$/', Rule::unique('exp_forms', 'exp_no')->ignore($id)],
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen],
            'commercial_invoice_id' => ['required', 'integer', Rule::exists('commercial_invoices', 'id')->where('shipment_id', $this->input('shipment_id')), Rule::unique('exp_forms', 'commercial_invoice_id')->whereNull('deleted_at')->ignore($id), new \App\Rules\CiForExp],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
            'submitted_on' => ['nullable', 'date', 'after_or_equal:issued_on', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'exp_no' => 'EXP No.',
            'shipment_id' => 'Shipment',
            'commercial_invoice_id' => 'Commercial Invoice',
            'account_id' => 'AD Bank Account',
            'issued_on' => 'Issued On',
            'submitted_on' => 'Submitted to Bank On',
            'remarks' => 'Remarks',
        ];
    }
}
