{{--
    Add / edit form for GRNs. The rules live in App\Http\Requests\Admin\Inventory\GrnRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit GRN') : __('Add New GRN')"
             :action="$item ? route('admin.grn.update', $item->id) : route('admin.grn.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.grn.index')"
             back-label="GRNs"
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

    <x-form-field label="Warehouse" name="warehouse_id" width="col-12 col-md-4" required>
        <select id="warehouse_id" name="warehouse_id" class="form-select {{ $invalid('warehouse_id') }}" required>
            <option value="">@lang('Select Warehouse')</option>
            @foreach ($warehouseOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('warehouse_id', $item?->warehouse_id ?? request()->query('warehouse_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Purchase" name="purchase_id" width="col-12 col-md-4">
        <select id="purchase_id" name="purchase_id" class="form-select {{ $invalid('purchase_id') }}">
            <option value="">@lang('Select Purchase')</option>
            @foreach ($purchaseOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('purchase_id', $item?->purchase_id ?? request()->query('purchase_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Material Booking" name="material_booking_id" width="col-12 col-md-4">
        <select id="material_booking_id" name="material_booking_id" class="form-select {{ $invalid('material_booking_id') }}">
            <option value="">@lang('Select Material Booking')</option>
            @foreach ($materialBookingOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('material_booking_id', $item?->material_booking_id ?? request()->query('material_booking_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Received On" name="received_on" width="col-12 col-md-4" required>
        <input type="date" id="received_on" name="received_on" class="form-control {{ $invalid('received_on') }}"
               value="{{ old('received_on', optional($item?->received_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Supplier Challan No." name="challan_no" width="col-12 col-md-4">
        <input type="text" id="challan_no" name="challan_no" class="form-control {{ $invalid('challan_no') }}"
               value="{{ old('challan_no', $item?->challan_no ?? null) }}" maxlength="60">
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
