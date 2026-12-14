<?php

namespace App\Http\Requests\Admin\Realization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Factory Payables, built from the column types of `factory_payables`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class FactoryPayableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('factorypayable')?->id;

        return [
            'factory_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory']), new \App\Rules\IncomeCheck("fp_factory", $this->all(), $id)],
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\IncomeCheck("fp_order", $this->all(), $id)],
            'realization_id' => ['nullable', 'integer', 'exists:realizations,id', new \App\Rules\IncomeCheck("fp_realization", $this->all(), $id)],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\IncomeCheck("fp_amount", $this->all(), $id)],
            'due_on' => ['nullable', 'date'],
            'paid_amount' => ['required', 'numeric', 'min:0', new \App\Rules\IncomeCheck("fp_paid", $this->all(), $id)],
            'paid_on' => ['nullable', 'date', \Illuminate\Validation\Rule::requiredIf(fn () => (float) $this->input("paid_amount") > 0), 'before_or_equal:today'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', \Illuminate\Validation\Rule::requiredIf(fn () => (float) $this->input("paid_amount") > 0), new \App\Rules\FinanceCheck("pay_account", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'factory_id' => 'Factory',
            'order_id' => 'Order',
            'realization_id' => 'From Export Money',
            'amount' => 'Owed to Factory',
            'due_on' => 'Due Date',
            'paid_amount' => 'Paid Direct',
            'paid_on' => 'Paid On',
            'account_id' => 'Paid From Account',
            'remarks' => 'Remarks',
        ];
    }
}
