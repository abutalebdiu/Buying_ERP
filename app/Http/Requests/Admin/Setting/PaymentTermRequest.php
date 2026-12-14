<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Payment Terms, built from the column types of `payment_terms`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PaymentTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('paymentterm')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('payment_terms', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'type' => ['nullable', Rule::in(array_keys(['lc_sight' => 'LC at sight', 'lc_usance' => 'LC usance', 'tt_advance' => 'TT in advance', 'tt_after' => 'TT after shipment', 'dp' => 'D/P', 'da' => 'D/A', 'cad' => 'CAD', 'open' => 'Open account']))],
            'days' => ['nullable', 'integer', 'min:0'],
            'advance_pct' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'name' => 'Name',
            'type' => 'Type',
            'days' => 'Days',
            'advance_pct' => 'Advance %',
        ];
    }
}
