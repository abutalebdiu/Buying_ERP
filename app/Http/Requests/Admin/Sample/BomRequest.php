<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for BOMs, built from the column types of `boms`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('bom')?->id;

        return [
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'version' => ['required', 'integer', 'min:1', Rule::unique('boms', 'version')->where('style_id', $this->input('style_id'))->whereNull('deleted_at')->ignore($id)],
            'is_active' => ['required', 'boolean'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'style_id' => 'Style',
            'version' => 'Version',
            'is_active' => 'Is Active',
        ];
    }
}
