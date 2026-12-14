<?php

namespace App\Http\Requests\Admin\HR;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Performance Reviews, built from the column types of `performance_reviews`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PerformanceReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('performancereview')?->id;

        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id', new \App\Rules\HrCheck("review_lock", $this->all(), $id)],
            'period' => ['required', 'string', 'max:191', new \App\Rules\HrCheck("review_period", $this->all(), $id)],
            'reviewer_id' => ['required', 'integer', 'exists:employees,id', new \App\Rules\HrCheck("review_people", $this->all(), $id)],
            'reviewed_on' => ['required', 'date', 'before_or_equal:today'],
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'comment' => ['nullable', 'string'],
            'strengths' => ['nullable', 'string'],
            'improvements' => ['nullable', 'string'],
            'goals' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'employee_id' => 'Employee',
            'period' => 'Period (2026, 2026-H1, 2026-Q2)',
            'reviewer_id' => 'Reviewer',
            'reviewed_on' => 'Reviewed On',
            'score' => 'Score (%)',
            'comment' => 'Overall Comment',
            'strengths' => 'Strengths',
            'improvements' => 'To Improve',
            'goals' => 'Goals for Next Period',
        ];
    }
}
