<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Posting Rules, built from the column types of `posting_rules`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PostingRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('postingrule')?->id;

        return [
            'event' => ['required', Rule::in(array_keys(['export_invoice' => 'Commercial invoice made final (export bill owed by the buyer)', 'factory_payable' => 'Factory payable recorded (pass-through, D04)', 'factory_paid' => 'Factory paid directly from a bank account', 'commission_accrual' => 'Commission invoice, income at shipment (IFRS 15 setting only)', 'commission_received' => 'Commission money received, income on receipt (D05 default)', 'commission_collected' => 'Commission money received against an invoice already booked (IFRS 15 setting)', 'commission_kept' => 'Commission kept out of export money (pass-through, income on receipt)', 'commission_credit_note' => 'Credit note against a booked commission invoice (IFRS 15 setting)', 'export_realized' => 'Export money received in the bank', 'bank_charges' => 'Bank charges taken out of money received', 'export_short' => 'Export money short (written off)', 'fx_gain' => 'Exchange gain on settling a foreign amount', 'fx_loss' => 'Exchange loss on settling a foreign amount', 'dist_factory' => 'Export money paid to the factory', 'dist_btb' => 'Export money paid for a BTB bill', 'dist_pc' => 'Export money used to repay packing credit', 'dist_margin' => 'Export money kept as BTB margin', 'dist_erq' => 'Export money moved to the ERQ account', 'dist_ait' => 'AIT deducted at source from export money', 'btb_accepted' => 'BTB bill accepted (own BTB LC, D08)', 'btb_paid' => 'BTB bill paid at maturity from the LC bank account', 'packing_credit' => 'Packing credit or EDF loan received', 'freight_bill' => 'Freight, C&F or transport bill', 'freight_paid' => 'Freight bill paid', 'claim_credit_note' => 'Credit note to the buyer for a claim', 'factory_debit_note' => 'Debit note to the factory', 'recovery_payable' => 'Claim recovered by cutting the factory payable', 'recovery_cash' => 'Claim money paid by the factory', 'fx_revaluation_gain' => 'Month-end revaluation gain', 'fx_revaluation_loss' => 'Month-end revaluation loss']))],
            'business_model' => ['required', Rule::in(array_keys(['any' => 'Any', 'agency' => 'Buying house commission', 'direct' => 'Direct export']))],
            'money_path' => ['required', Rule::in(array_keys(['any' => 'Any', 'pass_through' => 'Full payment through buying house', 'commission_only' => 'Commission only'])), Rule::unique('posting_rules', 'money_path')->where('event', $this->input('event'))->where('business_model', $this->input('business_model'))->whereNull('deleted_at')->ignore($id), Rule::unique('posting_rules', 'money_path')->where('event', $this->input('event'))->where('business_model', $this->input('business_model'))->whereNull('deleted_at')->ignore($id), new \App\Rules\FinanceCheck("rule_path", $this->all(), $id)],
            'debit_ledger_id' => ['nullable', 'integer', Rule::exists('ledger_accounts', 'id')->whereIn('is_group', [0]), new \App\Rules\FinanceCheck("rule_debit", $this->all(), $id)],
            'credit_ledger_id' => ['nullable', 'integer', Rule::exists('ledger_accounts', 'id')->whereIn('is_group', [0]), new \App\Rules\FinanceCheck("rule_credit", $this->all(), $id)],
            'description' => ['nullable', 'string', 'max:191'],
            'is_active' => ['required', 'boolean'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'event' => 'Event',
            'business_model' => 'Business Model',
            'money_path' => 'Money Path',
            'debit_ledger_id' => 'Debit Ledger (blank: from the record)',
            'credit_ledger_id' => 'Credit Ledger (blank: from the record)',
            'description' => 'Description',
            'is_active' => 'Rule Is On',
        ];
    }
}
