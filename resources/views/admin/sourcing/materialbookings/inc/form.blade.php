{{--
    Add / edit form for Material Bookings. The rules live in App\Http\Requests\Admin\Sourcing\MaterialBookingRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Material Booking') : __('Add New Material Booking')"
             :action="$item ? route('admin.materialbooking.update', $item->id) : route('admin.materialbooking.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.materialbooking.index')"
             back-label="Material Bookings"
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

    <x-form-field label="Booking No." name="code" width="col-12 col-md-4" required>
        <input type="text" id="code" name="code" class="form-control {{ $invalid('code') }}"
               value="{{ old('code', $item?->code ?? null) }}" required maxlength="30">
    </x-form-field>


    <x-form-field label="Order" name="order_id" width="col-12 col-md-4" required>
        <select id="order_id" name="order_id" class="form-select {{ $invalid('order_id') }}" required>
            <option value="">@lang('Select Order')</option>
            @foreach ($orderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_id', $item?->order_id ?? request()->query('order_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Supplier" name="supplier_id" width="col-12 col-md-4" required>
        <select id="supplier_id" name="supplier_id" class="form-select {{ $invalid('supplier_id') }}" required>
            <option value="">@lang('Select Supplier')</option>
            @foreach ($supplierOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('supplier_id', $item?->supplier_id ?? request()->query('supplier_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Material" name="product_id" width="col-12 col-md-4" required>
        <select id="product_id" name="product_id" class="form-select {{ $invalid('product_id') }}" required>
            <option value="">@lang('Select Material')</option>
            @foreach ($productOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('product_id', $item?->product_id ?? request()->query('product_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Qty" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="0.001">
    </x-form-field>


    <x-form-field label="Unit" name="uom_id" width="col-12 col-md-4" required>
        <select id="uom_id" name="uom_id" class="form-select {{ $invalid('uom_id') }}" required>
            <option value="">@lang('Select Unit')</option>
            @foreach ($uomOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('uom_id', $item?->uom_id ?? request()->query('uom_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Price" name="price" width="col-12 col-md-4" required>
        <input type="number" id="price" name="price" class="form-control {{ $invalid('price') }}"
               value="{{ old('price', $item?->price ?? '0.0000') }}" required step="0.0001" min="0.0001">
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4" required>
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}" required>
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Exchange Rate" name="exchange_rate" width="col-12 col-md-4" required>
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? '1.000000') }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="ETA" name="eta" width="col-12 col-md-4" required>
        <input type="date" id="eta" name="eta" class="form-control {{ $invalid('eta') }}"
               value="{{ old('eta', optional($item?->eta)->format('Y-m-d')) }}" required>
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
