<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Buyer Visit Expenses, built from the column types of `buyer_visit_expenses`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BuyerVisitExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('buyervisitexpense')?->id;

        return [
            'buyer_visit_id' => ['required', 'integer', 'exists:buyer_visits,id'],
            'expense_category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'vendor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['supplier', 'hotel', 'transport', 'forwarder', 'cnf', 'agent'])],
            'spent_on' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'buyer_visit_id' => 'Buyer Visit',
            'expense_category_id' => 'Expense Category',
            'vendor_id' => 'Vendor',
            'spent_on' => 'Spent On',
            'amount' => 'Amount',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
        ];
    }
}
