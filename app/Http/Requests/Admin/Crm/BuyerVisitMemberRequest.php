<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Buyer Visit Members, built from the column types of `buyer_visit_members`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BuyerVisitMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('buyervisitmember')?->id;

        return [
            'buyer_visit_id' => ['required', 'integer', 'exists:buyer_visits,id'],
            'name' => ['required', 'string', 'max:191'],
            'designation' => ['nullable', 'string', 'max:191'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'buyer_visit_id' => 'Buyer Visit',
            'name' => 'Name',
            'designation' => 'Designation',
        ];
    }
}
