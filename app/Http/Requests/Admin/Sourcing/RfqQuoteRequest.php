<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for RFQ Quotes, built from the column types of `rfq_quotes`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class RfqQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('rfqquote')?->id;

        return [
            'rfq_id' => ['required', 'integer', 'exists:rfqs,id', new \App\Rules\RfqOpen],
            'factory_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory']), Rule::unique('rfq_quotes', 'factory_id')->where('rfq_id', $this->input('rfq_id'))->ignore($id)],
            'price' => ['required', 'numeric', 'min:0.0001'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6'],
            'lead_days' => ['required', 'integer', 'min:1', 'max:365'],
            'valid_until' => ['required', 'date'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'rfq_id' => 'RFQ',
            'factory_id' => 'Factory',
            'price' => 'Price / pc',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
            'lead_days' => 'Lead Time (days)',
            'valid_until' => 'Valid Until',
        ];
    }
}
