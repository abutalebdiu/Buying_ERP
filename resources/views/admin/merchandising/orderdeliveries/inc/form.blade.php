{{--
    Add / edit form for Order Deliveries. The rules live in App\Http\Requests\Admin\Merchandising\OrderDeliveryRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Order Delivery') : __('Add New Order Delivery')"
             :action="$item ? route('admin.orderdelivery.update', $item->id) : route('admin.orderdelivery.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.orderdelivery.index')"
             back-label="Order Deliveries"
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

    <x-form-field label="Order" name="order_id" width="col-12 col-md-4" required>
        <select id="order_id" name="order_id" class="form-select {{ $invalid('order_id') }}" required>
            <option value="">@lang('Select Order')</option>
            @foreach ($orderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_id', $item?->order_id ?? request()->query('order_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    @include('admin.merchandising.fields.order-line', ['item' => $item ?? null])

    <x-form-field label="Delivery No" name="delivery_no" width="col-12 col-md-4" required>
        <input type="number" id="delivery_no" name="delivery_no" class="form-control {{ $invalid('delivery_no') }}"
               value="{{ old('delivery_no', $item?->delivery_no ?? null) }}" required min="1" max="99">
    </x-form-field>


    <x-form-field label="Ex Factory On" name="ex_factory_on" width="col-12 col-md-4" required>
        <input type="date" id="ex_factory_on" name="ex_factory_on" class="form-control {{ $invalid('ex_factory_on') }}"
               value="{{ old('ex_factory_on', optional($item?->ex_factory_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="ETD" name="etd" width="col-12 col-md-4">
        <input type="date" id="etd" name="etd" class="form-control {{ $invalid('etd') }}"
               value="{{ old('etd', optional($item?->etd)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Qty" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="0.001">
    </x-form-field>


    <x-form-field label="Ship Mode" name="ship_mode" width="col-12 col-md-4" required>
        <select id="ship_mode" name="ship_mode" class="form-select {{ $invalid('ship_mode') }}" required>
            <option value="">@lang('Select Ship Mode')</option>
            @foreach (['sea' => 'Sea', 'air' => 'Air', 'sea_air' => 'Sea-air', 'road' => 'Road', 'courier' => 'Courier'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('ship_mode', $item?->ship_mode ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Destination Port" name="destination_port_id" width="col-12 col-md-4">
        <select id="destination_port_id" name="destination_port_id" class="form-select {{ $invalid('destination_port_id') }}">
            <option value="">@lang('Select Destination Port')</option>
            @foreach ($destinationPortOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('destination_port_id', $item?->destination_port_id ?? request()->query('destination_port_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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
