{{--
    Add / edit form for Containers. The rules live in App\Http\Requests\Admin\Logistics\ContainerRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Container') : __('Add New Container')"
             :action="$item ? route('admin.container.update', $item->id) : route('admin.container.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.container.index')"
             back-label="Containers"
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


    <x-form-field label="Container No." name="container_no" width="col-12 col-md-4" required>
        <input type="text" id="container_no" name="container_no" class="form-control {{ $invalid('container_no') }}"
               value="{{ old('container_no', $item?->container_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Seal No." name="seal_no" width="col-12 col-md-4" required>
        <input type="text" id="seal_no" name="seal_no" class="form-control {{ $invalid('seal_no') }}"
               value="{{ old('seal_no', $item?->seal_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Size" name="size" width="col-12 col-md-4" required>
        <select id="size" name="size" class="form-select {{ $invalid('size') }}" required>
            <option value="">@lang('Select Size')</option>
            @foreach (['20GP' => '20 ft standard', '40GP' => '40 ft standard', '40HC' => '40 ft high cube', '45HC' => '45 ft high cube', '20RF' => '20 ft reefer', '40RF' => '40 ft reefer'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('size', $item?->size ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Loaded Volume (CBM)" name="cbm" width="col-12 col-md-4" required>
        <input type="number" id="cbm" name="cbm" class="form-control {{ $invalid('cbm') }}"
               value="{{ old('cbm', $item?->cbm ?? '0.000') }}" required step="0.001" min="0.01" max="86">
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
