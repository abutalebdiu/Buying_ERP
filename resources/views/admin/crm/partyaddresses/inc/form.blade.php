{{--
    Add / edit form for Party Addresses. The rules live in App\Http\Requests\Admin\Crm\PartyAddressRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Party Address') : __('Add New Party Address')"
             :action="$item ? route('admin.partyaddress.update', $item->id) : route('admin.partyaddress.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.partyaddress.index')"
             back-label="Party Addresses"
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

    <x-form-field label="Party" name="user_id" width="col-12 col-md-4" required>
        <select id="user_id" name="user_id" class="form-select {{ $invalid('user_id') }}" required>
            <option value="">@lang('Select Party')</option>
            @foreach ($userOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('user_id', $item?->user_id ?? request()->query('user_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Type" name="type" width="col-12 col-md-4" required>
        <select id="type" name="type" class="form-select {{ $invalid('type') }}" required>
            <option value="">@lang('Select Type')</option>
            @foreach (['bill_to' => 'Bill to', 'ship_to' => 'Ship to', 'notify' => 'Notify party', 'office' => 'Office', 'factory' => 'Factory', 'warehouse' => 'Warehouse'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('type', $item?->type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Address" name="address" width="col-12" required>
        <textarea id="address" name="address" rows="3" class="form-control {{ $invalid('address') }}" required>{{ old('address', $item?->address ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Country" name="country_id" width="col-12 col-md-4">
        <select id="country_id" name="country_id" class="form-select {{ $invalid('country_id') }}">
            <option value="">@lang('Select Country')</option>
            @foreach ($countryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('country_id', $item?->country_id ?? request()->query('country_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Port" name="port_id" width="col-12 col-md-4">
        <select id="port_id" name="port_id" class="form-select {{ $invalid('port_id') }}">
            <option value="">@lang('Select Port')</option>
            @foreach ($portOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('port_id', $item?->port_id ?? request()->query('port_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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
