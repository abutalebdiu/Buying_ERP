<?php

namespace App\Http\Requests\Admin\Merchandising;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for T&A Templates, built from the column types of `ta_templates`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class TaTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('tatemplate')?->id;

        return [
            'name' => ['required', 'string', 'max:191'],
            'business_model' => ['required', Rule::in(array_keys(['agency' => 'Buying house commission', 'direct' => 'Direct export', 'both' => 'Both']))],
            'lead_days' => ['required', 'integer', 'min:1', 'max:365'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'name' => 'Name',
            'business_model' => 'Business Model',
            'lead_days' => 'Lead Time (days)',
        ];
    }
}
