<?php

namespace App\Http\Requests\Admin\Claim;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Claim Lines, built from the column types of `claim_lines`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ClaimLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('claimline')?->id;

        return [
            'buyer_claim_id' => ['required', 'integer', 'exists:buyer_claims,id'],
            'order_detail_id' => ['required', 'integer', 'exists:order_details,id', new \App\Rules\IncomeCheck("cl_line", $this->all(), $id)],
            'defect_code_id' => ['nullable', 'integer', 'exists:defect_codes,id'],
            'qty' => ['required', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\IncomeCheck("cl_line_amount", $this->all(), $id)],
            'remarks' => ['nullable', 'string', 'max:191'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'buyer_claim_id' => 'Claim',
            'order_detail_id' => 'Order Line',
            'defect_code_id' => 'Defect',
            'qty' => 'Pcs',
            'amount' => 'Amount',
            'remarks' => 'Remarks',
        ];
    }
}
