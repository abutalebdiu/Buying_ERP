{{--
    Add / edit form for Cartons. The rules live in App\Http\Requests\Admin\Commercial\CartonRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Carton') : __('Add New Carton')"
             :action="$item ? route('admin.carton.update', $item->id) : route('admin.carton.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.carton.index')"
             back-label="Cartons"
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

    <x-form-field label="Packing List" name="packing_list_id" width="col-12 col-md-4" required>
        <select id="packing_list_id" name="packing_list_id" class="form-select {{ $invalid('packing_list_id') }}" required>
            <option value="">@lang('Select Packing List')</option>
            @foreach ($packingListOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('packing_list_id', $item?->packing_list_id ?? request()->query('packing_list_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Carton From" name="carton_from" width="col-12 col-md-4" required>
        <input type="number" id="carton_from" name="carton_from" class="form-control {{ $invalid('carton_from') }}"
               value="{{ old('carton_from', $item?->carton_from ?? null) }}" required min="1" max="99999">
    </x-form-field>


    <x-form-field label="Carton To" name="carton_to" width="col-12 col-md-4" required>
        <input type="number" id="carton_to" name="carton_to" class="form-control {{ $invalid('carton_to') }}"
               value="{{ old('carton_to', $item?->carton_to ?? null) }}" required min="1" max="99999">
    </x-form-field>


    @include('admin.commercial.fields.shipment-line', ['item' => $item ?? null])

    <x-form-field label="Colour" name="color_id" width="col-12 col-md-4">
        <select id="color_id" name="color_id" class="form-select {{ $invalid('color_id') }}">
            <option value="">@lang('Select Colour')</option>
            @foreach ($colorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('color_id', $item?->color_id ?? request()->query('color_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    @include('admin.commercial.fields.size-ratio', ['item' => $item ?? null])

    <x-form-field label="Pcs / Carton" name="pcs_per_carton" width="col-12 col-md-4" required>
        <input type="number" id="pcs_per_carton" name="pcs_per_carton" class="form-control {{ $invalid('pcs_per_carton') }}"
               value="{{ old('pcs_per_carton', $item?->pcs_per_carton ?? null) }}" required min="1" max="9999">
    </x-form-field>


    <x-form-field label="Net kg / Carton" name="net_kg" width="col-12 col-md-4" required>
        <input type="number" id="net_kg" name="net_kg" class="form-control {{ $invalid('net_kg') }}"
               value="{{ old('net_kg', $item?->net_kg ?? '0.000') }}" required step="0.001" min="0.01" max="500">
    </x-form-field>


    <x-form-field label="Gross kg / Carton" name="gross_kg" width="col-12 col-md-4" required>
        <input type="number" id="gross_kg" name="gross_kg" class="form-control {{ $invalid('gross_kg') }}"
               value="{{ old('gross_kg', $item?->gross_kg ?? '0.000') }}" required step="0.001" min="0.01" max="500">
    </x-form-field>


    <x-form-field label="Carton Size (L x W x H cm)" name="dims" width="col-12 col-md-4" required>
        <input type="text" id="dims" name="dims" class="form-control {{ $invalid('dims') }}"
               value="{{ old('dims', $item?->dims ?? null) }}" required maxlength="191">
    </x-form-field>

</x-form-card>
