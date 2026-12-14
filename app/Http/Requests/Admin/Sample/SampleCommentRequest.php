<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Sample Comments, built from the column types of `sample_comments`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class SampleCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('samplecomment')?->id;

        return [
            'sample_id' => ['required', 'integer', 'exists:samples,id'],
            'commented_on' => ['required', 'date'],
            'comment' => ['required', 'string'],
            'result' => ['required', Rule::in(array_keys(['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected']))],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'sample_id' => 'Sample',
            'commented_on' => 'Commented On',
            'comment' => 'Comment',
            'result' => 'Result',
        ];
    }
}
