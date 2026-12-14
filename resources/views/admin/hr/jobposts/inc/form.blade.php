{{--
    Add / edit form for Job Posts. The rules live in App\Http\Requests\Admin\HR\JobPostRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Job Post') : __('Add New Job Post')"
             :action="$item ? route('admin.jobpost.update', $item->id) : route('admin.jobpost.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.jobpost.index')"
             back-label="Job Posts"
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

    <x-form-field label="Job Title" name="title" width="col-12 col-md-4" required>
        <input type="text" id="title" name="title" class="form-control {{ $invalid('title') }}"
               value="{{ old('title', $item?->title ?? request()->query('title', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Department" name="department_id" width="col-12 col-md-4" required>
        <select id="department_id" name="department_id" class="form-select {{ $invalid('department_id') }}" required>
            <option value="">@lang('Select Department')</option>
            @foreach ($departmentOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('department_id', $item?->department_id ?? request()->query('department_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Designation" name="designation_id" width="col-12 col-md-4">
        <select id="designation_id" name="designation_id" class="form-select {{ $invalid('designation_id') }}">
            <option value="">@lang('Select Designation')</option>
            @foreach ($designationOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('designation_id', $item?->designation_id ?? request()->query('designation_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Employment Type" name="employment_type" width="col-12 col-md-4" required>
        <select id="employment_type" name="employment_type" class="form-select {{ $invalid('employment_type') }}" required>
            <option value="">@lang('Select Employment Type')</option>
            @foreach (['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'intern' => 'Intern'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('employment_type', $item?->employment_type ?? request()->query('employment_type', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Work Place" name="location" width="col-12 col-md-4">
        <input type="text" id="location" name="location" class="form-control {{ $invalid('location') }}"
               value="{{ old('location', $item?->location ?? request()->query('location', null)) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Vacancies" name="vacancies" width="col-12 col-md-4" required>
        <input type="number" id="vacancies" name="vacancies" class="form-control {{ $invalid('vacancies') }}"
               value="{{ old('vacancies', $item?->vacancies ?? request()->query('vacancies', null)) }}" required min="1" max="500">
    </x-form-field>


    <x-form-field label="Opens On" name="opens_on" width="col-12 col-md-4" required>
        <input type="date" id="opens_on" name="opens_on" class="form-control {{ $invalid('opens_on') }}"
               value="{{ old('opens_on', optional($item?->opens_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Closes On" name="closes_on" width="col-12 col-md-4" required>
        <input type="date" id="closes_on" name="closes_on" class="form-control {{ $invalid('closes_on') }}"
               value="{{ old('closes_on', optional($item?->closes_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Salary From (BDT/month)" name="salary_from" width="col-12 col-md-4">
        <input type="number" id="salary_from" name="salary_from" class="form-control {{ $invalid('salary_from') }}"
               value="{{ old('salary_from', $item?->salary_from ?? request()->query('salary_from', null)) }}" step="0.01" min="0">
    </x-form-field>


    <x-form-field label="Salary To (BDT/month)" name="salary_to" width="col-12 col-md-4">
        <input type="number" id="salary_to" name="salary_to" class="form-control {{ $invalid('salary_to') }}"
               value="{{ old('salary_to', $item?->salary_to ?? request()->query('salary_to', null)) }}" step="0.01" min="0">
    </x-form-field>


    <x-form-field label="Job Description" name="description" width="col-12">
        <textarea id="description" name="description" rows="3" class="form-control {{ $invalid('description') }}">{{ old('description', $item?->description ?? request()->query('description', null)) }}</textarea>
    </x-form-field>


    <x-form-field label="Stage" name="stage" width="col-12 col-md-4" required>
        <select id="stage" name="stage" class="form-select {{ $invalid('stage') }}" required>
            <option value="">@lang('Select Stage')</option>
            @foreach (['open' => 'Open', 'on_hold' => 'On hold', 'closed' => 'Closed', 'filled' => 'Filled'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('stage', $item?->stage ?? request()->query('stage', 'open')) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Why Closed" name="closed_reason" width="col-12 col-md-4">
        <input type="text" id="closed_reason" name="closed_reason" class="form-control {{ $invalid('closed_reason') }}"
               value="{{ old('closed_reason', $item?->closed_reason ?? request()->query('closed_reason', null)) }}" maxlength="191">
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
