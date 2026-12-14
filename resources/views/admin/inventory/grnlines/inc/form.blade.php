{{--
    Add / edit form for GRN Lines. The rules live in App\Http\Requests\Admin\Inventory\GrnLineRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit GRN Line') : __('Add New GRN Line')"
             :action="$item ? route('admin.grnline.update', $item->id) : route('admin.grnline.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.grnline.index')"
             back-label="GRN Lines"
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

    <x-form-field label="GRN" name="grn_id" width="col-12 col-md-4" required>
        <select id="grn_id" name="grn_id" class="form-select {{ $invalid('grn_id') }}" required>
            <option value="">@lang('Select GRN')</option>
            @foreach ($grnOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('grn_id', $item?->grn_id ?? request()->query('grn_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Product" name="product_id" width="col-12 col-md-4" required>
        <select id="product_id" name="product_id" class="form-select {{ $invalid('product_id') }}" required>
            <option value="">@lang('Select Product')</option>
            @foreach ($productOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('product_id', $item?->product_id ?? request()->query('product_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Colour" name="color_id" width="col-12 col-md-4">
        <select id="color_id" name="color_id" class="form-select {{ $invalid('color_id') }}">
            <option value="">@lang('Select Colour')</option>
            @foreach ($colorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('color_id', $item?->color_id ?? request()->query('color_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Purchase Line" name="purchase_detail_id" width="col-12 col-md-4">
        <select id="purchase_detail_id" name="purchase_detail_id" class="form-select {{ $invalid('purchase_detail_id') }}">
            <option value="">@lang('Select Purchase Line')</option>
            @foreach ($purchaseDetailOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('purchase_detail_id', $item?->purchase_detail_id ?? request()->query('purchase_detail_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Lot" name="lot_id" width="col-12 col-md-4">
        <select id="lot_id" name="lot_id" class="form-select {{ $invalid('lot_id') }}">
            <option value="">@lang('Select Lot')</option>
            @foreach ($lotOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('lot_id', $item?->lot_id ?? request()->query('lot_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Bin" name="bin_id" width="col-12 col-md-4">
        <select id="bin_id" name="bin_id" class="form-select {{ $invalid('bin_id') }}">
            <option value="">@lang('Select Bin')</option>
            @foreach ($binOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('bin_id', $item?->bin_id ?? request()->query('bin_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Qty" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="0.001">
    </x-form-field>


    <x-form-field label="Unit" name="uom_id" width="col-12 col-md-4">
        <select id="uom_id" name="uom_id" class="form-select {{ $invalid('uom_id') }}">
            <option value="">@lang('Select Unit')</option>
            @foreach ($uomOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('uom_id', $item?->uom_id ?? request()->query('uom_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Unit Cost (BDT)" name="unit_cost" width="col-12 col-md-4">
        <input type="number" id="unit_cost" name="unit_cost" class="form-control {{ $invalid('unit_cost') }}"
               value="{{ old('unit_cost', $item?->unit_cost ?? '0.0000') }}" step="0.0001" min="0">
    </x-form-field>

</x-form-card>
