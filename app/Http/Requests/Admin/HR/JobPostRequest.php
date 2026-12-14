<?php

namespace App\Http\Requests\Admin\HR;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Job Posts, built from the column types of `job_posts`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class JobPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('jobpost')?->id;

        return [
            'title' => ['required', 'string', 'max:191', 'min:3'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'designation_id' => ['nullable', 'integer', 'exists:designations,id', new \App\Rules\HrCheck("post_designation", $this->all(), $id)],
            'employment_type' => ['required', Rule::in(array_keys(['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'intern' => 'Intern']))],
            'location' => ['nullable', 'string', 'max:191'],
            'vacancies' => ['required', 'integer', 'min:1', 'max:500', new \App\Rules\HrCheck("post_vacancies", $this->all(), $id)],
            'opens_on' => ['required', 'date', new \App\Rules\HrCheck("post_opens", $this->all(), $id)],
            'closes_on' => ['required', 'date', ...($this->filled('opens_on') ? ['after_or_equal:opens_on'] : [])],
            'salary_from' => ['nullable', 'numeric', 'min:0'],
            'salary_to' => ['nullable', 'numeric', 'min:0', 'gte:salary_from'],
            'description' => ['nullable', 'string'],
            'stage' => ['required', Rule::in(array_keys(['open' => 'Open', 'on_hold' => 'On hold', 'closed' => 'Closed', 'filled' => 'Filled'])), new \App\Rules\HrCheck("post_stage", $this->all(), $id)],
            'closed_reason' => ['nullable', 'string', 'max:191'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'title' => 'Job Title',
            'department_id' => 'Department',
            'designation_id' => 'Designation',
            'employment_type' => 'Employment Type',
            'location' => 'Work Place',
            'vacancies' => 'Vacancies',
            'opens_on' => 'Opens On',
            'closes_on' => 'Closes On',
            'salary_from' => 'Salary From (BDT/month)',
            'salary_to' => 'Salary To (BDT/month)',
            'description' => 'Job Description',
            'stage' => 'Stage',
            'closed_reason' => 'Why Closed',
        ];
    }
}
