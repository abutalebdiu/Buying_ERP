<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Bill Matches, built from the column types of `invoice_matches`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class InvoiceMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('invoicematch')?->id;

        return [
            'purchase_id' => ['required', 'integer', 'exists:purchses,id'],
            'grn_id' => ['required', 'integer', Rule::exists('grns', 'id')->where('purchase_id', $this->input('purchase_id')), Rule::unique('invoice_matches', 'grn_id')->whereNull('deleted_at')->ignore($id), function ($attribute, $value, $fail) { if (\Illuminate\Support\Facades\DB::table('grns')->where('id', $value)->value('stage') !== 'posted') { $fail(__('Only a posted GRN is matched to a bill.')); } }],
            'bill_no' => ['required', 'string', 'max:191', Rule::unique('invoice_matches', 'bill_no')->where('purchase_id', $this->input('purchase_id'))->whereNull('deleted_at')->ignore($id)],
            'bill_on' => ['required', 'date', 'before_or_equal:today'],
            'bill_amount' => ['required', 'numeric', 'min:0.01'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'purchase_id' => 'Purchase',
            'grn_id' => 'GRN',
            'bill_no' => 'Supplier Bill No.',
            'bill_on' => 'Bill Date',
            'bill_amount' => 'Bill Amount (BDT)',
            'remarks' => 'Remarks',
        ];
    }
}
