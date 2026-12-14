{{--
    Add / edit form for Shipment Lines. The rules live in App\Http\Requests\Admin\Commercial\ShipmentLineRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Shipment Line') : __('Add New Shipment Line')"
             :action="$item ? route('admin.shipmentline.update', $item->id) : route('admin.shipmentline.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.shipmentline.index')"
             back-label="Shipment Lines"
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


    @include('admin.commercial.fields.ship-line', ['item' => $item ?? null])

    <x-form-field label="Delivery" name="order_delivery_id" width="col-12 col-md-4">
        <select id="order_delivery_id" name="order_delivery_id" class="form-select {{ $invalid('order_delivery_id') }}">
            <option value="">@lang('Select Delivery')</option>
            @foreach ($orderDeliveryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_delivery_id', $item?->order_delivery_id ?? request()->query('order_delivery_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Qty (pcs)" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="1">
    </x-form-field>


    <x-form-field label="Cartons" name="cartons" width="col-12 col-md-4">
        <input type="number" id="cartons" name="cartons" class="form-control {{ $invalid('cartons') }}"
               value="{{ old('cartons', $item?->cartons ?? null) }}" min="0" max="99999">
    </x-form-field>

</x-form-card>
