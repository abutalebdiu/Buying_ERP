<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Opportunities, built from the column types of `opportunities`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class OpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('opportunity')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('opportunities', 'code')->ignore($id)],
            'buyer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'title' => ['required', 'string', 'max:191'],
            'stage' => ['nullable', Rule::in(array_keys(['lead' => 'Lead', 'qualified' => 'Qualified', 'quotation' => 'Quotation sent', 'negotiation' => 'Negotiation', 'won' => 'Won', 'lost' => 'Lost']))],
            'expected_value' => ['required', 'numeric', 'min:0'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'expected_close' => ['nullable', 'date'],
            'owner_id' => ['nullable', 'integer', 'exists:employees,id'],
            'source' => ['nullable', Rule::in(array_keys(['existing_buyer' => 'Existing buyer', 'referral' => 'Referral', 'trade_fair' => 'Trade fair', 'email' => 'Email', 'website' => 'Website', 'visit' => 'Visit', 'other' => 'Other']))],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'buyer_id' => 'Buyer',
            'title' => 'Title',
            'stage' => 'Stage',
            'expected_value' => 'Expected Value',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
            'expected_close' => 'Expected Close',
            'owner_id' => 'Owner',
            'source' => 'Source',
        ];
    }
}
