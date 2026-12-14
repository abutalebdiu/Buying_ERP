{{--
    Add / edit form for Applicants. The rules live in App\Http\Requests\Admin\HR\ApplicantRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Applicant') : __('Add New Applicant')"
             :action="$item ? route('admin.applicant.update', $item->id) : route('admin.applicant.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.applicant.index')"
             back-label="Applicants"
             :submit="$item ? 'Update' : 'Save'">

    @if ($errors->any())
        <div class="col-12">
            <div class="alert alert-danger mb-0" role="alert">
                <i class="bi bi-exclamation-triangle"></i> @lang('Please correct the highlighted fields.')
            </div>
        </div>
    @endif

    <div class="col-12">
        <small class="text-muted">@lang('Fields marked') <span class="text-danger">*</span> @lang('are required.')</small>
    </div>

    @if ($returnTo)
        <input type="hidden" name="return_to" value="{{ $returnTo }}">
    @endif

    <x-form-field label="Job Post" name="job_post_id" width="col-12 col-md-4" required>
        <select id="job_post_id" name="job_post_id" class="form-select {{ $invalid('job_post_id') }}" required>
            <option value="">@lang('Select Job Post')</option>
            @foreach ($jobPostOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('job_post_id', $item?->job_post_id ?? request()->query('job_post_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Applied On" name="applied_on" width="col-12 col-md-4" required>
        <input type="date" id="applied_on" name="applied_on" class="form-control {{ $invalid('applied_on') }}"
               value="{{ old('applied_on', optional($item?->applied_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? request()->query('name', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Email" name="email" width="col-12 col-md-4">
        <input type="email" id="email" name="email" class="form-control {{ $invalid('email') }}"
               value="{{ old('email', $item?->email ?? request()->query('email', null)) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Mobile" name="phone" width="col-12 col-md-4" required>
        <input type="text" id="phone" name="phone" class="form-control {{ $invalid('phone') }}"
               value="{{ old('phone', $item?->phone ?? request()->query('phone', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Came Through" name="source" width="col-12 col-md-4" required>
        <select id="source" name="source" class="form-select {{ $invalid('source') }}" required>
            <option value="">@lang('Select Came Through')</option>
            @foreach (['website' => 'Company website', 'job_portal' => 'Job portal', 'referral' => 'Referral', 'walk_in' => 'Walk-in', 'agency' => 'Recruitment agency', 'social' => 'Social media', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('source', $item?->source ?? request()->query('source', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Current Company" name="current_company" width="col-12 col-md-4">
        <input type="text" id="current_company" name="current_company" class="form-control {{ $invalid('current_company') }}"
               value="{{ old('current_company', $item?->current_company ?? request()->query('current_company', null)) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Experience (years)" name="experience_years" width="col-12 col-md-4">
        <input type="number" id="experience_years" name="experience_years" class="form-control {{ $invalid('experience_years') }}"
               value="{{ old('experience_years', $item?->experience_years ?? request()->query('experience_years', null)) }}" step="0.1" min="0" max="60">
    </x-form-field>


    <x-form-field label="Expected Salary (BDT/month)" name="expected_salary" width="col-12 col-md-4">
        <input type="number" id="expected_salary" name="expected_salary" class="form-control {{ $invalid('expected_salary') }}"
               value="{{ old('expected_salary', $item?->expected_salary ?? request()->query('expected_salary', null)) }}" step="0.01" min="0">
    </x-form-field>


    <x-form-field label="Stage" name="stage" width="col-12 col-md-4">
        <select id="stage" name="stage" class="form-select {{ $invalid('stage') }}">
            <option value="">@lang('Select Stage')</option>
            @foreach (['applied' => 'Applied', 'shortlisted' => 'Shortlisted', 'interview' => 'Interview', 'offered' => 'Offered', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('stage', $item?->stage ?? request()->query('stage', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Interview At" name="interview_at" width="col-12 col-md-4">
        <input type="datetime-local" id="interview_at" name="interview_at" class="form-control {{ $invalid('interview_at') }}"
               value="{{ old('interview_at', optional($item?->interview_at)->format('Y-m-d\TH:i')) }}">
    </x-form-field>


    <x-form-field label="Interview Score (%)" name="interview_score" width="col-12 col-md-4">
        <input type="number" id="interview_score" name="interview_score" class="form-control {{ $invalid('interview_score') }}"
               value="{{ old('interview_score', $item?->interview_score ?? request()->query('interview_score', null)) }}" step="0.0001" min="0" max="100">
    </x-form-field>


    <x-form-field label="Salary Offered (BDT/month)" name="offered_salary" width="col-12 col-md-4">
        <input type="number" id="offered_salary" name="offered_salary" class="form-control {{ $invalid('offered_salary') }}"
               value="{{ old('offered_salary', $item?->offered_salary ?? request()->query('offered_salary', null)) }}" step="0.01" min="0">
    </x-form-field>


    <x-form-field label="Joining On" name="joining_on" width="col-12 col-md-4">
        <input type="date" id="joining_on" name="joining_on" class="form-control {{ $invalid('joining_on') }}"
               value="{{ old('joining_on', optional($item?->joining_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Why Not Taken" name="rejection_reason" width="col-12 col-md-4">
        <input type="text" id="rejection_reason" name="rejection_reason" class="form-control {{ $invalid('rejection_reason') }}"
               value="{{ old('rejection_reason', $item?->rejection_reason ?? request()->query('rejection_reason', null)) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12">
        <textarea id="remarks" name="remarks" rows="3" class="form-control {{ $invalid('remarks') }}">{{ old('remarks', $item?->remarks ?? request()->query('remarks', null)) }}</textarea>
    </x-form-field>


    @if ($item)
        <x-form-field label="Status" name="status" width="col-12 col-md-4" required>
            <select id="status" name="status" class="form-select {{ $invalid('status') }}" required>
                @foreach (['Active', 'Inactive'] as $option)
                    <option value="{{ $option }}" @selected(old('status', $item->status) === $option)>@lang($option)</option>
                @endforeach
            </select>
        </x-form-field>
    @endif

</x-form-card>
