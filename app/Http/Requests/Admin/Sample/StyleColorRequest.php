<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Style Colors, built from the column types of `style_colors`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class StyleColorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('stylecolor')?->id;

        return [
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'color_id' => ['required', 'integer', 'exists:colors,id', Rule::unique('style_colors', 'color_id')->where('style_id', $this->input('style_id'))->ignore($id)],
            'buyer_color_code' => ['nullable', 'string', 'max:191'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'style_id' => 'Style',
            'color_id' => 'Color',
            'buyer_color_code' => 'Buyer Color Code',
        ];
    }
}
