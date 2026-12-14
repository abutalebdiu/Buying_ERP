<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Bills of Export, built from the column types of `export_declarations`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ExportDeclarationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('exportdeclaration')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen],
            'number' => ['required', 'string', 'max:191', Rule::unique('export_declarations', 'number')->where('customs_station', $this->input('customs_station'))->whereNull('deleted_at')->ignore($id)],
            'declared_on' => ['required', 'date', 'before_or_equal:today'],
            'customs_station' => ['required', Rule::in(array_keys(['ctg_port' => 'Chattogram Custom House', 'dhaka_icd' => 'ICD Kamalapur, Dhaka', 'dhaka_air' => 'Dhaka Custom House (airport)', 'benapole' => 'Benapole Custom House', 'mongla' => 'Mongla Custom House', 'pangaon' => 'Pangaon ICT', 'other' => 'Other']))],
            'cnf_agent_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['cnf'])],
            'assessed_value' => ['required', 'numeric', 'min:0.01'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'number' => 'Bill of Export No.',
            'declared_on' => 'Declared On',
            'customs_station' => 'Customs Station',
            'cnf_agent_id' => 'C&F Agent',
            'assessed_value' => 'Assessed Value',
        ];
    }
}
