<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Exchange Rates, built from the column types of `exchange_rates`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ExchangeRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('exchangerate')?->id;

        return [
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id', Rule::unique('exchange_rates', 'currency_id')->where('rate_date', $this->input('rate_date'))->ignore($id)],
            'rate_date' => ['nullable', 'date'],
            'rate' => ['required', 'numeric', 'min:0'],
            'buy_rate' => ['required', 'numeric', 'min:0'],
            'sell_rate' => ['required', 'numeric', 'min:0'],
            'source' => ['nullable', 'string', 'max:30'],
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
