<?php

namespace App\Http\Requests\Admin\Lc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for LC Amendments, built from the column types of `lc_amendments`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class LcAmendmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('lcamendment')?->id;

        return [
            'lc_id' => ['required', 'integer', 'exists:lcs,id'],
            'amended_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\LcCheck("amend_date", $this->all(), $id)],
            'new_amount' => ['required', 'numeric', 'min:0', new \App\Rules\LcCheck("amend_amount", $this->all(), $id)],
            'new_expires_on' => ['nullable', 'date', ...($this->filled('new_last_ship_on') ? ['after_or_equal:new_last_ship_on'] : []), new \App\Rules\LcCheck("amend_expiry", $this->all(), $id)],
            'new_last_ship_on' => ['nullable', 'date', new \App\Rules\LcCheck("amend_ship", $this->all(), $id)],
            'changes' => ['required', 'string', 'min:10'],
            'accepted_on' => ['nullable', 'date', ...($this->filled('amended_on') ? ['after_or_equal:amended_on'] : []), 'before_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'lc_id' => 'LC',
            'amended_on' => 'Amendment Date',
            'new_amount' => 'New LC Amount',
            'new_expires_on' => 'New Expiry Date',
            'new_last_ship_on' => 'New Last Shipment Date',
            'changes' => 'What Changed',
            'accepted_on' => 'Accepted On',
        ];
    }
}
