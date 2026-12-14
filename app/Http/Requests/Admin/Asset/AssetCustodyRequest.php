<?php

namespace App\Http\Requests\Admin\Asset;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Asset Custodies, built from the column types of `asset_custodies`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class AssetCustodyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('assetcustody')?->id;

        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id', new \App\Rules\HrCheck("custody_asset", $this->all(), $id)],
            'employee_id' => ['required', 'integer', 'exists:employees,id', new \App\Rules\HrCheck("custody_employee", $this->all(), $id)],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'location' => ['nullable', 'string', 'max:191'],
            'purpose' => ['nullable', 'string', 'max:191'],
            'given_on' => ['required', 'date', 'before_or_equal:today'],
            'condition_out' => ['required', Rule::in(array_keys(['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged']))],
            'returned_on' => ['nullable', 'date', ...($this->filled('given_on') ? ['after_or_equal:given_on'] : []), 'before_or_equal:today'],
            'condition_in' => ['nullable', Rule::in(array_keys(['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged', 'lost' => 'Lost'])), new \App\Rules\HrCheck("custody_return", $this->all(), $id)],
            'return_note' => ['nullable', 'string', 'max:191'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'asset_id' => 'Asset',
            'employee_id' => 'Given To',
            'qty' => 'Quantity',
            'location' => 'Kept At',
            'purpose' => 'Purpose',
            'given_on' => 'Given On',
            'condition_out' => 'Condition When Given',
            'returned_on' => 'Returned On (blank: still held)',
            'condition_in' => 'Condition on Return',
            'return_note' => 'Return Note',
        ];
    }
}
