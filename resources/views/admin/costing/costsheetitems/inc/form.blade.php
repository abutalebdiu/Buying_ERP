{{--
    Add / edit form for Cost Sheet Items. The rules live in App\Http\Requests\Admin\Costing\CostSheetItemRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Cost Sheet Item') : __('Add New Cost Sheet Item')"
             :action="$item ? route('admin.costsheetitem.update', $item->id) : route('admin.costsheetitem.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.costsheetitem.index')"
             back-label="Cost Sheet Items"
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

    <x-form-field label="Cost Sheet" name="cost_sheet_id" width="col-12 col-md-4" required>
        <select id="cost_sheet_id" name="cost_sheet_id" class="form-select {{ $invalid('cost_sheet_id') }}" required>
            <option value="">@lang('Select Cost Sheet')</option>
            @foreach ($costSheetOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('cost_sheet_id', $item?->cost_sheet_id ?? request()->query('cost_sheet_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Cost Head" name="cost_head_id" width="col-12 col-md-4" required>
        <select id="cost_head_id" name="cost_head_id" class="form-select {{ $invalid('cost_head_id') }}" required>
            <option value="">@lang('Select Cost Head')</option>
            @foreach ($costHeadOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('cost_head_id', $item?->cost_head_id ?? request()->query('cost_head_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Product" name="product_id" width="col-12 col-md-4">
        <select id="product_id" name="product_id" class="form-select {{ $invalid('product_id') }}">
            <option value="">@lang('Select Product')</option>
            @foreach ($productOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('product_id', $item?->product_id ?? request()->query('product_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Consumption" name="consumption" width="col-12 col-md-4" required>
        <input type="number" id="consumption" name="consumption" class="form-control {{ $invalid('consumption') }}"
               value="{{ old('consumption', $item?->consumption ?? '0.000') }}" required step="0.001" min="0.001">
    </x-form-field>


    <x-form-field label="Unit Price" name="unit_price" width="col-12 col-md-4" required>
        <input type="number" id="unit_price" name="unit_price" class="form-control {{ $invalid('unit_price') }}"
               value="{{ old('unit_price', $item?->unit_price ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>

</x-form-card>
