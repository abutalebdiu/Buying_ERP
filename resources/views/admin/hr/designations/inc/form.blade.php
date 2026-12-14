{{--
    Add / edit form for Designations. The rules live in App\Http\Requests\Admin\HR\DesignationRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Designation') : __('Add New Designation')"
             :action="$item ? route('admin.designation.update', $item->id) : route('admin.designation.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.designation.index')"
             back-label="Designations"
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

    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Name (Bangla)" name="name_bn" width="col-12 col-md-4">
        <input type="text" id="name_bn" name="name_bn" class="form-control {{ $invalid('name_bn') }}"
               value="{{ old('name_bn', $item?->name_bn ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Grade" name="grade" width="col-12 col-md-4">
        <input type="text" id="grade" name="grade" class="form-control {{ $invalid('grade') }}"
               value="{{ old('grade', $item?->grade ?? null) }}" maxlength="30">
    </x-form-field>


    <x-form-field label="Department" name="department_id" width="col-12 col-md-4">
        <select id="department_id" name="department_id" class="form-select {{ $invalid('department_id') }}">
            <option value="">@lang('Select Department')</option>
            @foreach ($departmentOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('department_id', $item?->department_id ?? null) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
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
