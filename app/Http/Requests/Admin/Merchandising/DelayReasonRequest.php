<?php

namespace App\Http\Requests\Admin\Merchandising;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Delay Reasons, built from the column types of `delay_reasons`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class DelayReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('delayreason')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('delay_reasons', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'name' => 'Name',
        ];
    }
}
