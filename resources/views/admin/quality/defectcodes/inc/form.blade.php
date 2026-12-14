{{--
    Add / edit form for Defect Codes. The rules live in App\Http\Requests\Admin\Quality\DefectCodeRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Defect Code') : __('Add New Defect Code')"
             :action="$item ? route('admin.defectcode.update', $item->id) : route('admin.defectcode.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.defectcode.index')"
             back-label="Defect Codes"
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


    <x-form-field label="Severity" name="severity" width="col-12 col-md-4" required>
        <select id="severity" name="severity" class="form-select {{ $invalid('severity') }}" required>
            <option value="">@lang('Select Severity')</option>
            @foreach (['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('severity', $item?->severity ?? null) === (string) $option)>@lang($optionLabel)</option>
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
