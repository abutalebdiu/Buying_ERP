<?php

namespace App\Http\Requests\Admin\Realization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Money Shared Out, built from the column types of `realization_distributions`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class RealizationDistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('realizationdistribution')?->id;

        return [
            'realization_id' => ['required', 'integer', 'exists:realizations,id'],
            'head' => ['required', Rule::in(array_keys(['erq' => 'ERQ (retention quota) account', 'btb' => 'BTB bill paid', 'pc' => 'Packing credit repaid', 'margin' => 'BTB margin', 'factory' => 'Paid to the factory', 'commission' => 'Our commission', 'ait' => 'AIT deducted at source', 'fx' => 'Exchange difference', 'own' => 'Our account (balance)'])), new \App\Rules\IncomeCheck("dist_head", $this->all(), $id)],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', \Illuminate\Validation\Rule::requiredIf(fn () => in_array($this->input("head"), ["erq", "margin", "own"], true))],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\IncomeCheck("dist_amount", $this->all(), $id)],
            'commission_invoice_id' => ['nullable', 'integer', 'exists:commission_invoices,id', \Illuminate\Validation\Rule::requiredIf(fn () => $this->input("head") === "commission"), new \App\Rules\IncomeCheck("dist_ref", $this->all(), $id)],
            'factory_payable_id' => ['nullable', 'integer', 'exists:factory_payables,id', \Illuminate\Validation\Rule::requiredIf(fn () => $this->input("head") === "factory"), new \App\Rules\IncomeCheck("dist_ref", $this->all(), $id)],
            'btb_acceptance_id' => ['nullable', 'integer', 'exists:btb_acceptances,id', \Illuminate\Validation\Rule::requiredIf(fn () => $this->input("head") === "btb"), new \App\Rules\IncomeCheck("dist_ref", $this->all(), $id)],
            'export_loan_id' => ['nullable', 'integer', 'exists:export_loans,id', \Illuminate\Validation\Rule::requiredIf(fn () => $this->input("head") === "pc"), new \App\Rules\IncomeCheck("dist_ref", $this->all(), $id)],
            'remarks' => ['nullable', 'string', 'max:191'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'realization_id' => 'Export Money',
            'head' => 'Goes To',
            'account_id' => 'Bank Account',
            'amount' => 'Amount',
            'commission_invoice_id' => 'Commission Invoice',
            'factory_payable_id' => 'Factory Payable',
            'btb_acceptance_id' => 'BTB Bill',
            'export_loan_id' => 'Packing Credit / EDF',
            'remarks' => 'Remarks',
        ];
    }
}
