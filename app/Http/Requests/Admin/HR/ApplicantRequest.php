<?php

namespace App\Http\Requests\Admin\HR;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Applicants, built from the column types of `applicants`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ApplicantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('applicant')?->id;

        return [
            'job_post_id' => ['required', 'integer', 'exists:job_posts,id', new \App\Rules\HrCheck("applicant_post", $this->all(), $id)],
            'applied_on' => ['required', 'date', 'before_or_equal:today'],
            'name' => ['required', 'string', 'max:191', 'min:2'],
            'email' => ['nullable', 'email', 'string', 'max:191', new \App\Rules\HrCheck("applicant_contact", $this->all(), $id)],
            'phone' => ['required', 'string', 'max:191', 'regex:/^\\+?[0-9][0-9\\s\\-()]{6,19}$/', new \App\Rules\HrCheck("applicant_contact", $this->all(), $id)],
            'source' => ['required', Rule::in(array_keys(['website' => 'Company website', 'job_portal' => 'Job portal', 'referral' => 'Referral', 'walk_in' => 'Walk-in', 'agency' => 'Recruitment agency', 'social' => 'Social media', 'other' => 'Other']))],
            'current_company' => ['nullable', 'string', 'max:191'],
            'experience_years' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'expected_salary' => ['nullable', 'numeric', 'min:0'],
            'stage' => ['nullable', Rule::in(array_keys(['applied' => 'Applied', 'shortlisted' => 'Shortlisted', 'interview' => 'Interview', 'offered' => 'Offered', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn'])), new \App\Rules\HrCheck("applicant_stage", $this->all(), $id)],
            'interview_at' => ['nullable', 'date'],
            'interview_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'offered_salary' => ['nullable', 'numeric', 'min:0', new \App\Rules\HrCheck("applicant_offer", $this->all(), $id)],
            'joining_on' => ['nullable', 'date', new \App\Rules\HrCheck("applicant_joining", $this->all(), $id)],
            'rejection_reason' => ['nullable', 'string', 'max:191'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'job_post_id' => 'Job Post',
            'applied_on' => 'Applied On',
            'name' => 'Name',
            'email' => 'Email',
            'phone' => 'Mobile',
            'source' => 'Came Through',
            'current_company' => 'Current Company',
            'experience_years' => 'Experience (years)',
            'expected_salary' => 'Expected Salary (BDT/month)',
            'stage' => 'Stage',
            'interview_at' => 'Interview At',
            'interview_score' => 'Interview Score (%)',
            'offered_salary' => 'Salary Offered (BDT/month)',
            'joining_on' => 'Joining On',
            'rejection_reason' => 'Why Not Taken',
            'remarks' => 'Remarks',
        ];
    }
}
