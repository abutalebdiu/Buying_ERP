<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Asset Categories, built from the column types of `asset_categories`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class AssetCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('assetcategory')?->id;

        return [
            'name' => ['required', 'string', 'max:191'],
            'depreciation_method' => ['nullable', Rule::in(array_keys(['straight_line' => 'Straight line', 'reducing_balance' => 'Reducing balance']))],
            'rate' => ['required', 'numeric', 'min:0'],
            'useful_life' => ['nullable', 'integer', 'min:0'],
            'ledger_account_id' => ['nullable', 'integer', 'exists:ledger_accounts,id'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'name' => 'Name',
            'depreciation_method' => 'Depreciation Method',
            'rate' => 'Rate',
            'useful_life' => 'Useful Life',
            'ledger_account_id' => 'Ledger Account',
        ];
    }
}
