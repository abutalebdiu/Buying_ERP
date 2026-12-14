{{--
    Add / edit form for Inspection Defects. The rules live in App\Http\Requests\Admin\Quality\InspectionDefectRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Inspection Defect') : __('Add New Inspection Defect')"
             :action="$item ? route('admin.inspectiondefect.update', $item->id) : route('admin.inspectiondefect.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.inspectiondefect.index')"
             back-label="Inspection Defects"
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

    <x-form-field label="Inspection" name="inspection_id" width="col-12 col-md-4" required>
        <select id="inspection_id" name="inspection_id" class="form-select {{ $invalid('inspection_id') }}" required>
            <option value="">@lang('Select Inspection')</option>
            @foreach ($inspectionOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('inspection_id', $item?->inspection_id ?? request()->query('inspection_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Defect" name="defect_code_id" width="col-12 col-md-4" required>
        <select id="defect_code_id" name="defect_code_id" class="form-select {{ $invalid('defect_code_id') }}" required>
            <option value="">@lang('Select Defect')</option>
            @foreach ($defectCodeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('defect_code_id', $item?->defect_code_id ?? request()->query('defect_code_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Severity" name="severity" width="col-12 col-md-4">
        <select id="severity" name="severity" class="form-select {{ $invalid('severity') }}">
            <option value="">@lang('Select Severity')</option>
            @foreach (['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('severity', $item?->severity ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Found" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? null) }}" required min="1">
    </x-form-field>


    <x-form-field label="Remark" name="remark" width="col-12 col-md-4">
        <input type="text" id="remark" name="remark" class="form-control {{ $invalid('remark') }}"
               value="{{ old('remark', $item?->remark ?? null) }}" maxlength="191">
    </x-form-field>

</x-form-card>
