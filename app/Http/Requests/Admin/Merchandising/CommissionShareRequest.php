<?php

namespace App\Http\Requests\Admin\Merchandising;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Commission Shares, built from the column types of `commission_shares`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CommissionShareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('commissionshare')?->id;

        return [
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\OrderOpen],
            'party_type' => ['required', Rule::in(array_keys(['agent' => 'Agent (party)', 'employee' => 'Employee']))],
            'party_id' => ['required', 'integer', 'min:0', new \App\Rules\CommissionSharePartyExists($this->input('party_type'))],
            'basis' => ['required', Rule::in(array_keys(['percent' => 'Percent of the order commission', 'per_piece' => 'Per piece', 'fixed' => 'Fixed amount']))],
            'rate' => ['required', 'numeric', 'min:0', \App\Support\OrderMerch::shareRateRule($this->input('basis')), new \App\Rules\SharesWithinCommission($this->input('order_id'), $this->input('basis'), $this->route('commissionshare')?->id ?? $this->route('commissionshare'))],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'order_id' => 'Order',
            'party_type' => 'Paid To (type)',
            'party_id' => 'Paid To',
            'basis' => 'Basis',
            'rate' => 'Rate',
        ];
    }
}
