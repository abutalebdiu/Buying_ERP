{{--
    Add / edit form for Units of Measure. The rules live in App\Http\Requests\Admin\Setting\UomRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit UOM') : __('Add New UOM')"
             :action="$item ? route('admin.uom.update', $item->id) : route('admin.uom.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.uom.index')"
             back-label="Units of Measure"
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


    <x-form-field label="Base UOM" name="base_uom_id" width="col-12 col-md-4">
        <select id="base_uom_id" name="base_uom_id" class="form-select {{ $invalid('base_uom_id') }}">
            <option value="">@lang('Select Base UOM')</option>
            @foreach ($baseUomOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('base_uom_id', $item?->base_uom_id ?? null) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Factor" name="factor" width="col-12 col-md-4" required>
        <input type="number" id="factor" name="factor" class="form-control {{ $invalid('factor') }}"
               value="{{ old('factor', $item?->factor ?? '0.000000') }}" required step="0.000001" min="0">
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
