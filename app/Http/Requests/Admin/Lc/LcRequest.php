<?php

namespace App\Http\Requests\Admin\Lc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Export LCs, built from the column types of `lcs`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class LcRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('lc')?->id;

        return [
            'lc_no' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{4,39}$/', Rule::unique('lcs', 'lc_no')->ignore($id)],
            'kind' => ['required', Rule::in(array_keys(['export' => 'Export LC from the buyer', 'transferable' => 'Transferable export LC', 'transferred' => 'Transferred to the factory'])), new \App\Rules\LcCheck("lc_kind", $this->all(), $id)],
            'is_own' => ['required', 'boolean', new \App\Rules\LcCheck("lc_own", $this->all(), $id)],
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer']), new \App\Rules\FixedOnceLines('lcs', $id, 'lc_orders', 'lc_id')],
            'beneficiary_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory']), \Illuminate\Validation\Rule::requiredIf(fn () => ! $this->boolean("is_own"))],
            'issuing_bank' => ['required', 'string', 'max:191'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', \Illuminate\Validation\Rule::requiredIf(fn () => $this->boolean("is_own"))],
            'lc_type' => ['required', Rule::in(array_keys(['sight' => 'At sight', 'usance' => 'Usance (acceptance)', 'deferred' => 'Deferred payment', 'upas' => 'UPAS (usance payable at sight)']))],
            'currency_id' => ['required', 'integer', 'exists:currencies,id', new \App\Rules\FixedOnceLines('lcs', $id, 'lc_orders', 'lc_id')],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate($this->input("currency_id"))],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\LcCheck("lc_amount", $this->all(), $id)],
            'freight_amount' => ['required', 'numeric', 'min:0'],
            'insurance_amount' => ['required', 'numeric', 'min:0'],
            'commission_amount' => ['required', 'numeric', 'min:0', new \App\Rules\LcCheck("lc_costs", $this->all(), $id)],
            'tolerance_pct' => ['required', 'numeric', 'min:0', 'max:10'],
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
            'expires_on' => ['required', 'date', ...($this->filled('last_ship_on') ? ['after_or_equal:last_ship_on'] : [])],
            'last_ship_on' => ['required', 'date', ...($this->filled('issued_on') ? ['after_or_equal:issued_on'] : [])],
            'presentation_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'partial_allowed' => ['required', 'boolean'],
            'transship_allowed' => ['required', 'boolean'],
            'payment_term_id' => ['nullable', 'integer', 'exists:payment_terms,id'],
            'usance_days' => ['nullable', 'integer', 'min:1', 'max:360', \Illuminate\Validation\Rule::requiredIf(fn () => \App\Support\Lc::isUsance($this->input("lc_type"))), new \App\Rules\LcCheck("lc_usance", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'ud_no' => ['nullable', 'string', 'max:60'],
            'ud_date' => ['nullable', 'date', 'required_with:ud_no'],
            'ud_amendment' => ['nullable', 'string', 'max:60'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'lc_no' => 'LC No.',
            'kind' => 'LC Kind',
            'is_own' => 'Own LC (in our books)',
            'buyer_id' => 'Buyer (Applicant)',
            'beneficiary_id' => 'Beneficiary Factory',
            'issuing_bank' => 'Issuing Bank',
            'account_id' => 'Our Bank Account (Lien)',
            'lc_type' => 'Payment',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Rate to BDT',
            'amount' => 'LC Amount',
            'freight_amount' => 'Freight in LC Value',
            'insurance_amount' => 'Insurance in LC Value',
            'commission_amount' => 'Commission in LC Value',
            'tolerance_pct' => 'Tolerance %',
            'issued_on' => 'Issue Date',
            'expires_on' => 'Expiry Date',
            'last_ship_on' => 'Last Shipment Date',
            'presentation_days' => 'Presentation Days',
            'partial_allowed' => 'Partial Shipment Allowed',
            'transship_allowed' => 'Transhipment Allowed',
            'payment_term_id' => 'Payment Term',
            'usance_days' => 'Usance Days',
            'remarks' => 'Remarks',
            'ud_no' => 'UD No.',
            'ud_date' => 'UD Date',
            'ud_amendment' => 'UD Amendment',
        ];
    }
}
