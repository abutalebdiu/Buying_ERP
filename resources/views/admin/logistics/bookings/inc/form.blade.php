{{--
    Add / edit form for Bookings. The rules live in App\Http\Requests\Admin\Logistics\BookingRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Booking') : __('Add New Booking')"
             :action="$item ? route('admin.booking.update', $item->id) : route('admin.booking.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.booking.index')"
             back-label="Bookings"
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

    <x-form-field label="Shipment" name="shipment_id" width="col-12 col-md-4" required>
        <select id="shipment_id" name="shipment_id" class="form-select {{ $invalid('shipment_id') }}" required>
            <option value="">@lang('Select Shipment')</option>
            @foreach ($shipmentOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('shipment_id', $item?->shipment_id ?? request()->query('shipment_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Forwarder" name="forwarder_id" width="col-12 col-md-4" required>
        <select id="forwarder_id" name="forwarder_id" class="form-select {{ $invalid('forwarder_id') }}" required>
            <option value="">@lang('Select Forwarder')</option>
            @foreach ($forwarderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('forwarder_id', $item?->forwarder_id ?? request()->query('forwarder_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Booking No." name="booking_no" width="col-12 col-md-4" required>
        <input type="text" id="booking_no" name="booking_no" class="form-control {{ $invalid('booking_no') }}"
               value="{{ old('booking_no', $item?->booking_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Booked On" name="booked_on" width="col-12 col-md-4" required>
        <input type="date" id="booked_on" name="booked_on" class="form-control {{ $invalid('booked_on') }}"
               value="{{ old('booked_on', optional($item?->booked_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Cargo Cut-off" name="cut_off" width="col-12 col-md-4">
        <input type="datetime-local" id="cut_off" name="cut_off" class="form-control {{ $invalid('cut_off') }}"
               value="{{ old('cut_off', optional($item?->cut_off)->format('Y-m-d\TH:i')) }}">
    </x-form-field>


    <x-form-field label="Container Type" name="container_type" width="col-12 col-md-4">
        <select id="container_type" name="container_type" class="form-select {{ $invalid('container_type') }}">
            <option value="">@lang('Select Container Type')</option>
            @foreach (['20GP' => '20 ft standard (20GP)', '40GP' => '40 ft standard (40GP)', '40HC' => '40 ft high cube (40HC)', '45HC' => '45 ft high cube (45HC)', '20RF' => '20 ft reefer (20RF)', '40RF' => '40 ft reefer (40RF)', 'LCL' => 'LCL (shared container)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('container_type', $item?->container_type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Containers" name="container_qty" width="col-12 col-md-4">
        <input type="number" id="container_qty" name="container_qty" class="form-control {{ $invalid('container_qty') }}"
               value="{{ old('container_qty', $item?->container_qty ?? null) }}" min="1" max="50">
    </x-form-field>


    <x-form-field label="Vessel / Flight" name="vessel" width="col-12 col-md-4">
        <input type="text" id="vessel" name="vessel" class="form-control {{ $invalid('vessel') }}"
               value="{{ old('vessel', $item?->vessel ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="ETD" name="etd" width="col-12 col-md-4">
        <input type="date" id="etd" name="etd" class="form-control {{ $invalid('etd') }}"
               value="{{ old('etd', optional($item?->etd)->format('Y-m-d')) }}">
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
