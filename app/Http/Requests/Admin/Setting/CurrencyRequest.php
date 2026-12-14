<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Currencies, built from the column types of `currencies`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CurrencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('currency')?->id;

        return [
            'code' => ['required', 'string', 'size:3', Rule::unique('currencies', 'code')->ignore($id)],
            'name' => ['nullable', 'string', 'max:191'],
            'symbol' => ['nullable', 'string', 'max:191'],
            'decimals' => ['nullable', 'integer', 'min:0'],
            'is_base' => ['required', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        return collect($this->rules())->keys()
            ->mapWithKeys(fn ($field) => [$field => \Illuminate\Support\Str::of($field)->beforeLast('_id')->replace('_', ' ')->title()->toString()])
            ->all();
    }
}
