{{--
    Add / edit form for BOM Items. The rules live in App\Http\Requests\Admin\Sample\BomItemRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit BOM Item') : __('Add New BOM Item')"
             :action="$item ? route('admin.bomitem.update', $item->id) : route('admin.bomitem.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.bomitem.index')"
             back-label="BOM Items"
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

    <x-form-field label="BOM" name="bom_id" width="col-12 col-md-4" required>
        <select id="bom_id" name="bom_id" class="form-select {{ $invalid('bom_id') }}" required>
            <option value="">@lang('Select BOM')</option>
            @foreach ($bomOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('bom_id', $item?->bom_id ?? request()->query('bom_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Color" name="color_id" width="col-12 col-md-4">
        <select id="color_id" name="color_id" class="form-select {{ $invalid('color_id') }}">
            <option value="">@lang('Select Color')</option>
            @foreach ($colorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('color_id', $item?->color_id ?? request()->query('color_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Consumption" name="consumption" width="col-12 col-md-4" required>
        <input type="number" id="consumption" name="consumption" class="form-control {{ $invalid('consumption') }}"
               value="{{ old('consumption', $item?->consumption ?? '0.000') }}" required step="0.001" min="0.001">
    </x-form-field>


    <x-form-field label="UOM" name="uom_id" width="col-12 col-md-4" required>
        <select id="uom_id" name="uom_id" class="form-select {{ $invalid('uom_id') }}" required>
            <option value="">@lang('Select UOM')</option>
            @foreach ($uomOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('uom_id', $item?->uom_id ?? request()->query('uom_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Wastage %" name="wastage_pct" width="col-12 col-md-4" required>
        <input type="number" id="wastage_pct" name="wastage_pct" class="form-control {{ $invalid('wastage_pct') }}"
               value="{{ old('wastage_pct', $item?->wastage_pct ?? '0.0000') }}" required step="0.0001" min="0" max="100">
    </x-form-field>


    <x-form-field label="Placement" name="placement" width="col-12 col-md-4">
        <input type="text" id="placement" name="placement" class="form-control {{ $invalid('placement') }}"
               value="{{ old('placement', $item?->placement ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Supplier" name="supplier_id" width="col-12 col-md-4">
        <select id="supplier_id" name="supplier_id" class="form-select {{ $invalid('supplier_id') }}">
            <option value="">@lang('Select Supplier')</option>
            @foreach ($supplierOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('supplier_id', $item?->supplier_id ?? request()->query('supplier_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>

</x-form-card>
