{{--
    Add / edit form for Performance Reviews. The rules live in App\Http\Requests\Admin\HR\PerformanceReviewRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Performance Review') : __('Add New Performance Review')"
             :action="$item ? route('admin.performancereview.update', $item->id) : route('admin.performancereview.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.performancereview.index')"
             back-label="Performance Reviews"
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

    <x-form-field label="Employee" name="employee_id" width="col-12 col-md-4" required>
        <select id="employee_id" name="employee_id" class="form-select {{ $invalid('employee_id') }}" required>
            <option value="">@lang('Select Employee')</option>
            @foreach ($employeeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('employee_id', $item?->employee_id ?? request()->query('employee_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Period (2026, 2026-H1, 2026-Q2)" name="period" width="col-12 col-md-4" required>
        <input type="text" id="period" name="period" class="form-control {{ $invalid('period') }}"
               value="{{ old('period', $item?->period ?? request()->query('period', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Reviewer" name="reviewer_id" width="col-12 col-md-4" required>
        <select id="reviewer_id" name="reviewer_id" class="form-select {{ $invalid('reviewer_id') }}" required>
            <option value="">@lang('Select Reviewer')</option>
            @foreach ($reviewerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('reviewer_id', $item?->reviewer_id ?? request()->query('reviewer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Reviewed On" name="reviewed_on" width="col-12 col-md-4" required>
        <input type="date" id="reviewed_on" name="reviewed_on" class="form-control {{ $invalid('reviewed_on') }}"
               value="{{ old('reviewed_on', optional($item?->reviewed_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Score (%)" name="score" width="col-12 col-md-4" required>
        <input type="number" id="score" name="score" class="form-control {{ $invalid('score') }}"
               value="{{ old('score', $item?->score ?? request()->query('score', '0.0000')) }}" required step="0.0001" min="0" max="100">
    </x-form-field>


    <x-form-field label="Overall Comment" name="comment" width="col-12">
        <textarea id="comment" name="comment" rows="3" class="form-control {{ $invalid('comment') }}">{{ old('comment', $item?->comment ?? request()->query('comment', null)) }}</textarea>
    </x-form-field>


    <x-form-field label="Strengths" name="strengths" width="col-12">
        <textarea id="strengths" name="strengths" rows="3" class="form-control {{ $invalid('strengths') }}">{{ old('strengths', $item?->strengths ?? request()->query('strengths', null)) }}</textarea>
    </x-form-field>


    <x-form-field label="To Improve" name="improvements" width="col-12">
        <textarea id="improvements" name="improvements" rows="3" class="form-control {{ $invalid('improvements') }}">{{ old('improvements', $item?->improvements ?? request()->query('improvements', null)) }}</textarea>
    </x-form-field>


    <x-form-field label="Goals for Next Period" name="goals" width="col-12">
        <textarea id="goals" name="goals" rows="3" class="form-control {{ $invalid('goals') }}">{{ old('goals', $item?->goals ?? request()->query('goals', null)) }}</textarea>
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
