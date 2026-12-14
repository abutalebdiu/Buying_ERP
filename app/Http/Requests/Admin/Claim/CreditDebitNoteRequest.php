<?php

namespace App\Http\Requests\Admin\Claim;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Credit & Debit Notes, built from the column types of `credit_debit_notes`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CreditDebitNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('creditdebitnote')?->id;

        return [
            'note_type' => ['required', Rule::in(array_keys(['credit' => 'Credit note', 'debit' => 'Debit note']))],
            'party_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer', 'factory']), new \App\Rules\IncomeCheck("note_party", $this->all(), $id)],
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
            'buyer_claim_id' => ['nullable', 'integer', 'exists:buyer_claims,id', new \App\Rules\IncomeCheck("note_ref", $this->all(), $id)],
            'commission_invoice_id' => ['nullable', 'integer', 'exists:commission_invoices,id', new \App\Rules\IncomeCheck("note_ref", $this->all(), $id)],
            'factory_payable_id' => ['nullable', 'integer', 'exists:factory_payables,id', new \App\Rules\IncomeCheck("note_ref", $this->all(), $id)],
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id', \Illuminate\Validation\Rule::requiredIf(fn () => ! $this->filled("buyer_claim_id") && ! $this->filled("commission_invoice_id") && ! $this->filled("factory_payable_id"))],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate($this->input("currency_id"))],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'min:10'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'note_type' => 'Note',
            'party_id' => 'To Party',
            'issued_on' => 'Issue Date',
            'buyer_claim_id' => 'Buyer Claim',
            'commission_invoice_id' => 'Commission Invoice',
            'factory_payable_id' => 'Factory Payable',
            'currency_id' => 'Currency (blank: from the record)',
            'exchange_rate' => 'Rate to BDT',
            'amount' => 'Amount',
            'reason' => 'Reason',
        ];
    }
}
