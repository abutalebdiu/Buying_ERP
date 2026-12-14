<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Tech Packs, built from the column types of `tech_packs`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class TechPackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('techpack')?->id;

        return [
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'version' => ['required', 'integer', 'min:1', Rule::unique('tech_packs', 'version')->where('style_id', $this->input('style_id'))->ignore($id)],
            'received_on' => ['required', 'date'],
            'note' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'style_id' => 'Style',
            'version' => 'Version',
            'received_on' => 'Received On',
            'note' => 'Note',
        ];
    }
}
