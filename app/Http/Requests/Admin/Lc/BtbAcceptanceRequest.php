<?php

namespace App\Http\Requests\Admin\Lc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for BTB Acceptances, built from the column types of `btb_acceptances`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BtbAcceptanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('btbacceptance')?->id;

        return [
            'btb_lc_id' => ['required', 'integer', 'exists:btb_lcs,id'],
            'bill_no' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{2,39}$/', Rule::unique('btb_acceptances', 'bill_no')->where('btb_lc_id', $this->input('btb_lc_id'))->ignore($id)],
            'docs_received_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\LcCheck("acc_docs", $this->all(), $id)],
            'accepted_on' => ['nullable', 'date', ...($this->filled('docs_received_on') ? ['after_or_equal:docs_received_on'] : []), 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\LcCheck("acc_amount", $this->all(), $id)],
            'maturity_on' => ['nullable', 'date', ...($this->filled('accepted_on') ? ['after_or_equal:accepted_on'] : []), new \App\Rules\LcCheck("needs_accepted", $this->all(), $id)],
            'paid_on' => ['nullable', 'date', ...($this->filled('accepted_on') ? ['after_or_equal:accepted_on'] : []), 'before_or_equal:today', new \App\Rules\LcCheck("needs_accepted", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'btb_lc_id' => 'BTB LC',
            'bill_no' => 'Supplier Bill No.',
            'docs_received_on' => 'Documents Received',
            'accepted_on' => 'Accepted On',
            'amount' => 'Bill Amount',
            'maturity_on' => 'Maturity Date',
            'paid_on' => 'Paid On',
            'remarks' => 'Remarks',
        ];
    }
}
