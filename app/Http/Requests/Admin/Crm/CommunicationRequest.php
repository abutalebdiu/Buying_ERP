<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Communications, built from the column types of `communications`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CommunicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('communication')?->id;

        return [
            'related_type' => ['required', Rule::in(array_keys(['App\\Models\\User' => 'Party']))],
            'related_id' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', Rule::in(array_keys(['call' => 'Phone call', 'meeting' => 'Meeting', 'email' => 'Email', 'visit' => 'Visit', 'video' => 'Video call', 'message' => 'Message']))],
            'subject' => ['required', 'string', 'max:191'],
            'body' => ['nullable', 'string'],
            'happened_at' => ['required', 'date'],
            'next_action_on' => ['nullable', 'date'],
            'owner_id' => ['nullable', 'integer', 'exists:employees,id'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'related_type' => 'Party Type',
            'related_id' => 'Party',
            'type' => 'Type',
            'subject' => 'Subject',
            'body' => 'Body',
            'happened_at' => 'Happened At',
            'next_action_on' => 'Next Action On',
            'owner_id' => 'Owner',
        ];
    }
}
