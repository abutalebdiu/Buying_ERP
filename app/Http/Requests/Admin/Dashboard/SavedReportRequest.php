<?php

namespace App\Http\Requests\Admin\Dashboard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Saved Reports, built from the column types of `saved_reports`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class SavedReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('savedreport')?->id;

        return [
            'name' => ['required', 'string', 'max:191', 'min:2', new \App\Rules\DashCheck("view_name", $this->all(), $id)],
            'is_shared' => ['required', 'boolean', new \App\Rules\DashCheck("view_owner", $this->all(), $id)],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'name' => 'View Name',
            'is_shared' => 'Shared with Everyone',
        ];
    }
}
