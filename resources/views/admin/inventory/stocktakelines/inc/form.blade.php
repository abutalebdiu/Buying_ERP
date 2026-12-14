{{--
    Add / edit form for Stock Count Lines. The rules live in App\Http\Requests\Admin\Inventory\StocktakeLineRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Stock Count Line') : __('Add New Stock Count Line')"
             :action="$item ? route('admin.stocktakeline.update', $item->id) : route('admin.stocktakeline.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.stocktakeline.index')"
             back-label="Stock Count Lines"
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

    <x-form-field label="Stock Count" name="stocktake_id" width="col-12 col-md-4" required>
        <select id="stocktake_id" name="stocktake_id" class="form-select {{ $invalid('stocktake_id') }}" required>
            <option value="">@lang('Select Stock Count')</option>
            @foreach ($stocktakeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('stocktake_id', $item?->stocktake_id ?? request()->query('stocktake_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Counted Qty" name="counted_qty" width="col-12 col-md-4">
        <input type="number" id="counted_qty" name="counted_qty" class="form-control {{ $invalid('counted_qty') }}"
               value="{{ old('counted_qty', $item?->counted_qty ?? null) }}" step="0.001" min="0">
    </x-form-field>

</x-form-card>
