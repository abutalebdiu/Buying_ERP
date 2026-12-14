<?php

namespace App\Http\Requests\Admin\Merchandising;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for T&A Tasks, built from the column types of `ta_tasks`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class TaTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('tatask')?->id;

        return [
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\OrderOpen],
            'ta_template_task_id' => ['nullable', 'integer', 'exists:ta_template_tasks,id'],
            'name' => ['required', 'string', 'max:191'],
            'planned_on' => ['required', 'date'],
            'actual_on' => ['nullable', 'date'],
            'responsible_id' => ['nullable', 'integer', 'exists:employees,id'],
            'delay_reason_id' => ['nullable', 'integer', 'exists:delay_reasons,id', new \App\Rules\DelayReasonWhenLate($this->input('planned_on'), $this->input('actual_on'))],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'order_id' => 'Order',
            'ta_template_task_id' => 'T&A Template Task',
            'name' => 'Name',
            'planned_on' => 'Planned On',
            'actual_on' => 'Done On',
            'responsible_id' => 'Responsible',
            'delay_reason_id' => 'Delay Reason',
            'remarks' => 'Remarks',
        ];
    }
}
