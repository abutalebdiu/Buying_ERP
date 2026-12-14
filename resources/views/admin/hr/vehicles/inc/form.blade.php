{{--
    Add / edit form for Vehicles. The rules live in App\Http\Requests\Admin\HR\VehicleRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Vehicle') : __('Add New Vehicle')"
             :action="$item ? route('admin.vehicle.update', $item->id) : route('admin.vehicle.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.vehicle.index')"
             back-label="Vehicles"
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

    <x-form-field label="Reg. No." name="reg_no" width="col-12 col-md-4" required>
        <input type="text" id="reg_no" name="reg_no" class="form-control {{ $invalid('reg_no') }}"
               value="{{ old('reg_no', $item?->reg_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Model" name="model" width="col-12 col-md-4">
        <input type="text" id="model" name="model" class="form-control {{ $invalid('model') }}"
               value="{{ old('model', $item?->model ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Driver" name="driver_id" width="col-12 col-md-4">
        <select id="driver_id" name="driver_id" class="form-select {{ $invalid('driver_id') }}">
            <option value="">@lang('Select Driver')</option>
            @foreach ($driverOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('driver_id', $item?->driver_id ?? null) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Fitness Expires On" name="fitness_expires_on" width="col-12 col-md-4">
        <input type="date" id="fitness_expires_on" name="fitness_expires_on" class="form-control {{ $invalid('fitness_expires_on') }}"
               value="{{ old('fitness_expires_on', optional($item?->fitness_expires_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Tax Token Expires On" name="tax_token_expires_on" width="col-12 col-md-4">
        <input type="date" id="tax_token_expires_on" name="tax_token_expires_on" class="form-control {{ $invalid('tax_token_expires_on') }}"
               value="{{ old('tax_token_expires_on', optional($item?->tax_token_expires_on)->format('Y-m-d')) }}">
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
