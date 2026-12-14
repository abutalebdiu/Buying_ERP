{{--
    Add / edit form for Tracking Events. The rules live in App\Http\Requests\Admin\Logistics\ShipmentEventRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Tracking Event') : __('Add New Tracking Event')"
             :action="$item ? route('admin.shipmentevent.update', $item->id) : route('admin.shipmentevent.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.shipmentevent.index')"
             back-label="Tracking Events"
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


    <x-form-field label="Event" name="event" width="col-12 col-md-4" required>
        <select id="event" name="event" class="form-select {{ $invalid('event') }}" required>
            <option value="">@lang('Select Event')</option>
            @foreach (['cargo_received' => 'Cargo received by forwarder / CFS', 'stuffed' => 'Container stuffed and sealed', 'gate_in' => 'Gated in at port / ICD / airport', 'customs_cleared' => 'Export customs cleared', 'loaded' => 'Loaded on board', 'departed' => 'Departed (vessel / flight left)', 'transshipment' => 'Transshipment', 'arrived' => 'Arrived at port of discharge', 'import_cleared' => 'Cleared by import customs', 'delivered' => 'Delivered to buyer', 'delay' => 'Delay / hold'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('event', $item?->event ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Date & Time" name="happened_at" width="col-12 col-md-4" required>
        <input type="datetime-local" id="happened_at" name="happened_at" class="form-control {{ $invalid('happened_at') }}"
               value="{{ old('happened_at', optional($item?->happened_at)->format('Y-m-d\TH:i')) }}" required>
    </x-form-field>


    <x-form-field label="Place" name="location" width="col-12 col-md-4">
        <input type="text" id="location" name="location" class="form-control {{ $invalid('location') }}"
               value="{{ old('location', $item?->location ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Note" name="note" width="col-12 col-md-4">
        <input type="text" id="note" name="note" class="form-control {{ $invalid('note') }}"
               value="{{ old('note', $item?->note ?? null) }}" maxlength="191">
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
