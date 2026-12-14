<?php

namespace App\Http\Requests\Admin\Asset;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Asset Maintenances, built from the column types of `asset_maintenances`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class AssetMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('assetmaintenance')?->id;

        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id', new \App\Rules\HrCheck("maint_asset", $this->all(), $id)],
            'type' => ['required', Rule::in(array_keys(['repair' => 'Repair', 'service' => 'Routine service', 'amc' => 'Maintenance contract (AMC)', 'inspection' => 'Inspection / check', 'parts' => 'Parts replaced']))],
            'vendor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['service', 'supplier', 'transport'])],
            'work_done' => ['required', 'string', 'max:191', 'min:3'],
            'serviced_on' => ['required', 'date', 'before_or_equal:today'],
            'cost' => ['required', 'numeric', 'min:0'],
            'invoice_no' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ .]{1,59}$/'],
            'next_due_on' => ['nullable', 'date', ...($this->filled('serviced_on') ? ['after_or_equal:serviced_on'] : []), new \App\Rules\HrCheck("maint_next", $this->all(), $id)],
            'expense_id' => ['nullable', 'integer', 'exists:expenses,id', new \App\Rules\HrCheck("maint_expense", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'asset_id' => 'Asset',
            'type' => 'Type',
            'vendor_id' => 'Service Provider',
            'work_done' => 'Work Done',
            'serviced_on' => 'Serviced On',
            'cost' => 'Cost (BDT)',
            'invoice_no' => 'Bill No.',
            'next_due_on' => 'Next Service Due',
            'expense_id' => 'Paid by Expense (optional)',
            'remarks' => 'Remarks',
        ];
    }
}
