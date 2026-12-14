<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Certificates of Origin, built from the column types of `coo_records`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CooRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('coorecord')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen],
            'type' => ['required', Rule::in(array_keys(['coo' => 'Certificate of Origin (chamber)', 'gsp_form_a' => 'GSP Form A', 'rex' => 'REX statement on origin', 'cptpp' => 'Other preferential origin', 'non_preferential' => 'Non-preferential origin'])), Rule::unique('coo_records', 'type')->where('shipment_id', $this->input('shipment_id'))->whereNull('deleted_at')->ignore($id)],
            'number' => ['required', 'string', 'max:191'],
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
            'issued_by' => ['nullable', 'string', 'max:191'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'type' => 'Certificate',
            'number' => 'Certificate No.',
            'issued_on' => 'Issued On',
            'issued_by' => 'Issued By',
        ];
    }
}
