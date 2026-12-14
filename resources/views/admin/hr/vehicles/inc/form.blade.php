{{--
    Add / edit form for Vehicles. The rules live in App\Http\Requests\Admin\HR\VehicleRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Vehicle') : __('Add New Vehicle')"
             :action="$item ? route('admin.vehicle.update', $item->id) : route('admin.vehicle.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.vehicle.index')"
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

    @if ($returnTo)
        <input type="hidden" name="return_to" value="{{ $returnTo }}">
    @endif

    <x-form-field label="Registration No." name="reg_no" width="col-12 col-md-4" required>
        <input type="text" id="reg_no" name="reg_no" class="form-control {{ $invalid('reg_no') }}"
               value="{{ old('reg_no', $item?->reg_no ?? request()->query('reg_no', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Make & Model" name="model" width="col-12 col-md-4" required>
        <input type="text" id="model" name="model" class="form-control {{ $invalid('model') }}"
               value="{{ old('model', $item?->model ?? request()->query('model', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Fuel" name="fuel_type" width="col-12 col-md-4" required>
        <select id="fuel_type" name="fuel_type" class="form-select {{ $invalid('fuel_type') }}" required>
            <option value="">@lang('Select Fuel')</option>
            @foreach (['octane' => 'Octane', 'petrol' => 'Petrol', 'diesel' => 'Diesel', 'cng' => 'CNG', 'lpg' => 'LPG', 'hybrid' => 'Hybrid', 'electric' => 'Electric'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('fuel_type', $item?->fuel_type ?? request()->query('fuel_type', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Branch" name="branch_id" width="col-12 col-md-4">
        <select id="branch_id" name="branch_id" class="form-select {{ $invalid('branch_id') }}">
            <option value="">@lang('Select Branch')</option>
            @foreach ($branchOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('branch_id', $item?->branch_id ?? request()->query('branch_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Fixed Asset (optional)" name="asset_id" width="col-12 col-md-4">
        <select id="asset_id" name="asset_id" class="form-select {{ $invalid('asset_id') }}">
            <option value="">@lang('Select Fixed Asset (optional)')</option>
            @foreach ($assetOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('asset_id', $item?->asset_id ?? request()->query('asset_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Driver" name="driver_id" width="col-12 col-md-4">
        <select id="driver_id" name="driver_id" class="form-select {{ $invalid('driver_id') }}">
            <option value="">@lang('Select Driver')</option>
            @foreach ($driverOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('driver_id', $item?->driver_id ?? request()->query('driver_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Insurance Expires On" name="insurance_expires_on" width="col-12 col-md-4">
        <input type="date" id="insurance_expires_on" name="insurance_expires_on" class="form-control {{ $invalid('insurance_expires_on') }}"
               value="{{ old('insurance_expires_on', optional($item?->insurance_expires_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Route Permit Expires On" name="route_permit_expires_on" width="col-12 col-md-4">
        <input type="date" id="route_permit_expires_on" name="route_permit_expires_on" class="form-control {{ $invalid('route_permit_expires_on') }}"
               value="{{ old('route_permit_expires_on', optional($item?->route_permit_expires_on)->format('Y-m-d')) }}">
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
