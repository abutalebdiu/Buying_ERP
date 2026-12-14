{{--
    Add / edit form for Cost Centers. The rules live in App\Http\Requests\Admin\Setting\CostCenterRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Cost Center') : __('Add New Cost Center')"
             :action="$item ? route('admin.costcenter.update', $item->id) : route('admin.costcenter.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.costcenter.index')"
             back-label="Cost Centers"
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

    <x-form-field label="Code" name="code" width="col-12 col-md-4" required>
        <input type="text" id="code" name="code" class="form-control {{ $invalid('code') }}"
               value="{{ old('code', $item?->code ?? null) }}" required maxlength="30">
    </x-form-field>


    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Name (Bangla)" name="name_bn" width="col-12 col-md-4">
        <input type="text" id="name_bn" name="name_bn" class="form-control {{ $invalid('name_bn') }}"
               value="{{ old('name_bn', $item?->name_bn ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Branch" name="branch_id" width="col-12 col-md-4">
        <select id="branch_id" name="branch_id" class="form-select {{ $invalid('branch_id') }}">
            <option value="">@lang('Select Branch')</option>
            @foreach ($branchOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('branch_id', $item?->branch_id ?? null) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Parent" name="parent_id" width="col-12 col-md-4">
        <select id="parent_id" name="parent_id" class="form-select {{ $invalid('parent_id') }}">
            <option value="">@lang('Select Parent')</option>
            @foreach ($parentOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('parent_id', $item?->parent_id ?? null) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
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
