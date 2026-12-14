<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Bank Statement Lines, built from the column types of `bank_statement_lines`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BankStatementLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('bankstatementline')?->id;

        return [
            'bank_reconciliation_id' => ['required', 'integer', 'exists:bank_reconciliations,id', new \App\Rules\FinanceCheck("stmt_reconciliation", $this->all(), $id)],
            'line_on' => ['required', 'date', new \App\Rules\FinanceCheck("stmt_date", $this->all(), $id)],
            'description' => ['required', 'string', 'max:191'],
            'debit' => ['required', 'numeric', 'min:0', new \App\Rules\FinanceCheck("stmt_amount", $this->all(), $id)],
            'credit' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'bank_reconciliation_id' => 'Reconciliation',
            'line_on' => 'Date',
            'description' => 'Narration',
            'debit' => 'Money Out',
            'credit' => 'Money In',
        ];
    }
}
