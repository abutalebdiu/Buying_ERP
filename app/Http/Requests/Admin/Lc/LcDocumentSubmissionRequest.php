<?php

namespace App\Http\Requests\Admin\Lc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Documents to Bank, built from the column types of `lc_document_submissions`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class LcDocumentSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('lcdocumentsubmission')?->id;

        return [
            'lc_id' => ['required', 'integer', 'exists:lcs,id'],
            'commercial_invoice_id' => ['required', 'integer', 'exists:commercial_invoices,id', new \App\Rules\LcSubmissionInvoice($this->input("lc_id"), $id)],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', \Illuminate\Validation\Rule::requiredIf(fn () => \App\Support\Lc::ownBase($this->input("lc_id"), null))],
            'submitted_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\LcCheck("sub_date", $this->all(), $id)],
            'bill_no' => ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{2,39}$/', Rule::unique('lc_document_submissions', 'bill_no')->whereNull('deleted_at')->ignore($id)],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\LcCheck("sub_amount", $this->all(), $id)],
            'accepted_on' => ['nullable', 'date', ...($this->filled('submitted_on') ? ['after_or_equal:submitted_on'] : []), 'before_or_equal:today'],
            'maturity_on' => ['nullable', 'date', ...($this->filled('accepted_on') ? ['after_or_equal:accepted_on'] : []), new \App\Rules\LcCheck("needs_accepted", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'lc_id' => 'LC',
            'commercial_invoice_id' => 'Commercial Invoice',
            'account_id' => 'Negotiating Bank Account',
            'submitted_on' => 'Submitted On',
            'bill_no' => 'Bank Bill No. (FDBC)',
            'amount' => 'Bill Amount',
            'accepted_on' => 'Accepted On',
            'maturity_on' => 'Maturity Date',
            'remarks' => 'Remarks',
        ];
    }
}
