<?php

namespace App\Http\Requests\Admin\Merchandising;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for T&A Template Tasks, built from the column types of `ta_template_tasks`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class TaTemplateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('tatemplatetask')?->id;

        return [
            'ta_template_id' => ['required', 'integer', 'exists:ta_templates,id'],
            'name' => ['required', 'string', 'max:191', Rule::unique('ta_template_tasks', 'name')->where('ta_template_id', $this->input('ta_template_id'))->ignore($id)],
            'base' => ['required', Rule::in(array_keys(['order_date' => 'Order date', 'confirmed_on' => 'Order confirmation', 'ex_factory' => 'First ex-factory date']))],
            'offset_days' => ['required', 'integer', 'min:-365', 'max:365'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'sort' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'ta_template_id' => 'T&A Template',
            'name' => 'Name',
            'base' => 'Counted From',
            'offset_days' => 'Days (+ after, - before)',
            'role_id' => 'Role',
            'sort' => 'Sort',
        ];
    }
}
