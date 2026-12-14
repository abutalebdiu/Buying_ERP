<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Permits, built from the column types of `permits`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PermitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('permit')?->id;

        return [
            'permit_type' => ['required', Rule::in(array_keys(['ud' => 'UD (Utilization Declaration)', 'up' => 'UP (Utilization Permission)', 'export_permit' => 'Export permit', 'erc' => 'ERC (Export Registration Certificate)', 'irc' => 'IRC (Import Registration Certificate)', 'bond' => 'Bonded warehouse licence', 'epb' => 'EPB / association membership', 'other' => 'Other']))],
            'number' => ['required', 'string', 'max:191', Rule::unique('permits', 'number')->where('permit_type', $this->input('permit_type'))->whereNull('deleted_at')->ignore($id)],
            'related_type' => ['required', Rule::in(array_keys(['shipment' => 'A shipment', 'sales_contract' => 'A sales contract', 'company' => 'The company (licence)']))],
            'related_id' => ['nullable', 'integer', 'min:0', 'required_if:related_type,shipment,sales_contract', 'prohibited_if:related_type,company', new \App\Rules\PermitTarget($this->input('related_type'))],
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
            'expires_on' => ['nullable', 'date', ...($this->filled('issued_on') ? ['after_or_equal:issued_on'] : [])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'permit_type' => 'Permit',
            'number' => 'Permit No.',
            'related_type' => 'For',
            'related_id' => 'Record',
            'issued_on' => 'Issued On',
            'expires_on' => 'Expires On',
        ];
    }
}
