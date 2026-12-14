{{--
    Add / edit form for Shipments. The rules live in App\Http\Requests\Admin\Commercial\ShipmentRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Shipment') : __('Add New Shipment')"
             :action="$item ? route('admin.shipment.update', $item->id) : route('admin.shipment.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.shipment.index')"
             back-label="Shipments"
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

    <x-form-field label="Buyer" name="buyer_id" width="col-12 col-md-4" required>
        <select id="buyer_id" name="buyer_id" class="form-select {{ $invalid('buyer_id') }}" required>
            <option value="">@lang('Select Buyer')</option>
            @foreach ($buyerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_id', $item?->buyer_id ?? request()->query('buyer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Factory" name="factory_id" width="col-12 col-md-4">
        <select id="factory_id" name="factory_id" class="form-select {{ $invalid('factory_id') }}">
            <option value="">@lang('Select Factory')</option>
            @foreach ($factoryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('factory_id', $item?->factory_id ?? request()->query('factory_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Model" name="business_model" width="col-12 col-md-4" required>
        <select id="business_model" name="business_model" class="form-select {{ $invalid('business_model') }}" required>
            <option value="">@lang('Select Model')</option>
            @foreach (['agency' => 'Buying house commission', 'direct' => 'Direct export'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('business_model', $item?->business_model ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Ship Mode" name="ship_mode" width="col-12 col-md-4" required>
        <select id="ship_mode" name="ship_mode" class="form-select {{ $invalid('ship_mode') }}" required>
            <option value="">@lang('Select Ship Mode')</option>
            @foreach (['sea' => 'Sea', 'air' => 'Air', 'sea_air' => 'Sea-air', 'road' => 'Road', 'courier' => 'Courier'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('ship_mode', $item?->ship_mode ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Incoterm" name="incoterm_id" width="col-12 col-md-4">
        <select id="incoterm_id" name="incoterm_id" class="form-select {{ $invalid('incoterm_id') }}">
            <option value="">@lang('Select Incoterm')</option>
            @foreach ($incotermOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('incoterm_id', $item?->incoterm_id ?? request()->query('incoterm_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Port of Loading" name="loading_port_id" width="col-12 col-md-4" required>
        <select id="loading_port_id" name="loading_port_id" class="form-select {{ $invalid('loading_port_id') }}" required>
            <option value="">@lang('Select Port of Loading')</option>
            @foreach ($loadingPortOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('loading_port_id', $item?->loading_port_id ?? request()->query('loading_port_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Port of Discharge" name="discharge_port_id" width="col-12 col-md-4" required>
        <select id="discharge_port_id" name="discharge_port_id" class="form-select {{ $invalid('discharge_port_id') }}" required>
            <option value="">@lang('Select Port of Discharge')</option>
            @foreach ($dischargePortOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('discharge_port_id', $item?->discharge_port_id ?? request()->query('discharge_port_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Final Destination" name="destination" width="col-12 col-md-4">
        <input type="text" id="destination" name="destination" class="form-control {{ $invalid('destination') }}"
               value="{{ old('destination', $item?->destination ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Forwarder" name="forwarder_id" width="col-12 col-md-4">
        <select id="forwarder_id" name="forwarder_id" class="form-select {{ $invalid('forwarder_id') }}">
            <option value="">@lang('Select Forwarder')</option>
            @foreach ($forwarderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('forwarder_id', $item?->forwarder_id ?? request()->query('forwarder_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Vessel / Flight" name="vessel" width="col-12 col-md-4">
        <input type="text" id="vessel" name="vessel" class="form-control {{ $invalid('vessel') }}"
               value="{{ old('vessel', $item?->vessel ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Voyage" name="voyage" width="col-12 col-md-4">
        <input type="text" id="voyage" name="voyage" class="form-control {{ $invalid('voyage') }}"
               value="{{ old('voyage', $item?->voyage ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Ex-Factory" name="ex_factory_on" width="col-12 col-md-4" required>
        <input type="date" id="ex_factory_on" name="ex_factory_on" class="form-control {{ $invalid('ex_factory_on') }}"
               value="{{ old('ex_factory_on', optional($item?->ex_factory_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="ETD" name="etd" width="col-12 col-md-4">
        <input type="date" id="etd" name="etd" class="form-control {{ $invalid('etd') }}"
               value="{{ old('etd', optional($item?->etd)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="ETA" name="eta" width="col-12 col-md-4">
        <input type="date" id="eta" name="eta" class="form-control {{ $invalid('eta') }}"
               value="{{ old('eta', optional($item?->eta)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="B/L or AWB No." name="bl_no" width="col-12 col-md-4">
        <input type="text" id="bl_no" name="bl_no" class="form-control {{ $invalid('bl_no') }}"
               value="{{ old('bl_no', $item?->bl_no ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="B/L or AWB Date" name="bl_date" width="col-12 col-md-4">
        <input type="date" id="bl_date" name="bl_date" class="form-control {{ $invalid('bl_date') }}"
               value="{{ old('bl_date', optional($item?->bl_date)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12">
        <textarea id="remarks" name="remarks" rows="3" class="form-control {{ $invalid('remarks') }}">{{ old('remarks', $item?->remarks ?? null) }}</textarea>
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
