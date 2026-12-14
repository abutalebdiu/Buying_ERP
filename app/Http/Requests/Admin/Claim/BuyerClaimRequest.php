<?php

namespace App\Http\Requests\Admin\Claim;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Buyer Claims, built from the column types of `buyer_claims`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BuyerClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('buyerclaim')?->id;

        return [
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'order_id' => ['required', 'integer', Rule::exists('orders', 'id')->where('customer_id', $this->input('buyer_id')), new \App\Rules\IncomeCheck("cl_order", $this->all(), $id)],
            'shipment_id' => ['nullable', 'integer', 'exists:shipments,id', new \App\Rules\IncomeCheck("cl_shipment", $this->all(), $id)],
            'claim_type' => ['required', Rule::in(array_keys(['quality' => 'Quality / defects', 'short_shipment' => 'Short shipment', 'late_delivery' => 'Late delivery', 'discount' => 'Discount / price', 'chargeback' => 'Chargeback', 'other' => 'Other']))],
            'claimed_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\IncomeCheck("cl_date", $this->all(), $id)],
            'claimed_amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\IncomeCheck("cl_claimed", $this->all(), $id)],
            'agreed_amount' => ['nullable', 'numeric', 'min:0', \Illuminate\Validation\Rule::requiredIf(fn () => in_array($this->input("stage"), ["agreed", "settled"], true)), new \App\Rules\IncomeCheck("cl_agreed", $this->all(), $id)],
            'factory_share' => ['nullable', 'numeric', 'min:0', \Illuminate\Validation\Rule::requiredIf(fn () => in_array($this->input("stage"), ["agreed", "settled"], true)), new \App\Rules\IncomeCheck("cl_shares", $this->all(), $id)],
            'own_share' => ['nullable', 'numeric', 'min:0', \Illuminate\Validation\Rule::requiredIf(fn () => in_array($this->input("stage"), ["agreed", "settled"], true))],
            'settle_method' => ['nullable', Rule::in(array_keys(['deduct_payment' => 'Deducted from export payment', 'credit_note' => 'Credit note', 'commission' => 'Deducted from our commission', 'next_order' => 'Adjusted on next order', 'cash' => 'Paid by bank'])), \Illuminate\Validation\Rule::requiredIf(fn () => in_array($this->input("stage"), ["agreed", "settled"], true))],
            'stage' => ['required', Rule::in(array_keys(['open' => 'Open', 'agreed' => 'Agreed', 'settled' => 'Settled', 'rejected' => 'Rejected'])), new \App\Rules\IncomeCheck("cl_stage", $this->all(), $id)],
            'settled_on' => ['nullable', 'date', ...($this->filled('claimed_on') ? ['after_or_equal:claimed_on'] : []), \Illuminate\Validation\Rule::requiredIf(fn () => $this->input("stage") === "settled"), 'before_or_equal:today'],
            'description' => ['required', 'string', 'min:10'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'buyer_id' => 'Buyer',
            'order_id' => 'Order',
            'shipment_id' => 'Shipment',
            'claim_type' => 'Claim For',
            'claimed_on' => 'Claim Date',
            'claimed_amount' => 'Claimed',
            'agreed_amount' => 'Agreed',
            'factory_share' => 'Factory Bears',
            'own_share' => 'We Bear',
            'settle_method' => 'Settled By',
            'stage' => 'Stage',
            'settled_on' => 'Settled On',
            'description' => 'What the Buyer Says',
        ];
    }
}
