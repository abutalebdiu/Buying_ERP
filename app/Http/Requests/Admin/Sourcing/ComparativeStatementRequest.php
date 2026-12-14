<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Comparative Statements, built from the column types of `comparative_statements`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ComparativeStatementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('comparativestatement')?->id;

        return [
            'rfq_id' => ['required', 'integer', 'exists:rfqs,id', Rule::unique('comparative_statements', 'rfq_id')->whereNull('deleted_at')->ignore($id), new \App\Rules\RfqOpen],
            'selected_quote_id' => ['required', 'integer', Rule::exists('rfq_quotes', 'id')->where('rfq_id', $this->input('rfq_id')), new \App\Rules\QuoteStillValid],
            'reason' => ['required', 'string', 'min:10'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'rfq_id' => 'RFQ',
            'selected_quote_id' => 'Chosen Quote',
            'reason' => 'Why this factory',
        ];
    }
}
