<?php

namespace App\Http\Requests\Admin\Lc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Discrepancies, built from the column types of `discrepancies`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class DiscrepancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('discrepancy')?->id;

        return [
            'lc_document_submission_id' => ['required', 'integer', 'exists:lc_document_submissions,id'],
            'kind' => ['required', Rule::in(array_keys(['late_shipment' => 'Late shipment', 'late_presentation' => 'Late presentation', 'expired' => 'Presented after the LC expired', 'overdrawn' => 'Amount over the LC', 'other' => 'Other'])), new \App\Rules\LcCheck("disc_kind", $this->all(), $id)],
            'description' => ['required', 'string', 'min:5'],
            'fee' => ['required', 'numeric', 'min:0'],
            'resolved_on' => ['nullable', 'date', 'before_or_equal:today', new \App\Rules\LcCheck("resolved", $this->all(), $id)],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'lc_document_submission_id' => 'Documents',
            'kind' => 'Discrepancy',
            'description' => 'Details',
            'fee' => 'Discrepancy Fee',
            'resolved_on' => 'Settled On',
        ];
    }
}
