{{--
    Add / edit form for Stock Counts. The rules live in App\Http\Requests\Admin\Inventory\StocktakeRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Stock Count') : __('Add New Stock Count')"
             :action="$item ? route('admin.stocktake.update', $item->id) : route('admin.stocktake.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.stocktake.index')"
             back-label="Stock Counts"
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


    <x-form-field label="Counted On" name="counted_on" width="col-12 col-md-4" required>
        <input type="date" id="counted_on" name="counted_on" class="form-control {{ $invalid('counted_on') }}"
               value="{{ old('counted_on', optional($item?->counted_on)->format('Y-m-d')) }}" required>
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
