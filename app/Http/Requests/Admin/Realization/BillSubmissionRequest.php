<?php

namespace App\Http\Requests\Admin\Realization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Bills for Collection, built from the column types of `bill_submissions`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BillSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('billsubmission')?->id;

        return [
            'commercial_invoice_id' => ['required', 'integer', 'exists:commercial_invoices,id', Rule::unique('bill_submissions', 'commercial_invoice_id')->whereNull('deleted_at')->ignore($id), new \App\Rules\IncomeCheck("bs_invoice", $this->all(), $id)],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', \Illuminate\Validation\Rule::requiredIf(fn () => ($c = \App\Support\Income::ci($this->input("commercial_invoice_id"))) && \App\Support\Income::ciIsOurs($c))],
            'payment_mode' => ['required', Rule::in(array_keys(['tt' => 'TT after shipment', 'dp' => 'D/P (documents against payment)', 'da' => 'D/A (documents against acceptance)']))],
            'tenor_days' => ['nullable', 'integer', 'min:1', 'max:360', \Illuminate\Validation\Rule::requiredIf(fn () => $this->input("payment_mode") === "da")],
            'submitted_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\IncomeCheck("bs_date", $this->all(), $id)],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\IncomeCheck("bs_amount", $this->all(), $id)],
            'bank_ref' => ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ .]{2,59}$/'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'commercial_invoice_id' => 'Commercial Invoice',
            'account_id' => 'Collecting Bank Account',
            'payment_mode' => 'Payment Terms',
            'tenor_days' => 'D/A Tenor (days)',
            'submitted_on' => 'Sent to Bank On',
            'amount' => 'Bill Amount',
            'bank_ref' => 'Bank Bill No.',
            'remarks' => 'Remarks',
        ];
    }
}
