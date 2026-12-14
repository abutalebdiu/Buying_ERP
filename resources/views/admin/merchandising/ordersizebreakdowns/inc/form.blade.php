{{--
    Add / edit form for Order Size Breakdowns. The rules live in App\Http\Requests\Admin\Merchandising\OrderSizeBreakdownRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Order Size Breakdown') : __('Add New Order Size Breakdown')"
             :action="$item ? route('admin.ordersizebreakdown.update', $item->id) : route('admin.ordersizebreakdown.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.ordersizebreakdown.index')"
             back-label="Order Size Breakdowns"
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

    @include('admin.merchandising.fields.order-line', ['item' => $item ?? null])

    <x-form-field label="Color" name="color_id" width="col-12 col-md-4" required>
        <select id="color_id" name="color_id" class="form-select {{ $invalid('color_id') }}" required>
            <option value="">@lang('Select Color')</option>
            @foreach ($colorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('color_id', $item?->color_id ?? request()->query('color_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Size" name="size_id" width="col-12 col-md-4" required>
        <select id="size_id" name="size_id" class="form-select {{ $invalid('size_id') }}" required>
            <option value="">@lang('Select Size')</option>
            @foreach ($sizeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('size_id', $item?->size_id ?? request()->query('size_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Qty" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="1">
    </x-form-field>


    <x-form-field label="Price" name="price" width="col-12 col-md-4" required>
        <input type="number" id="price" name="price" class="form-control {{ $invalid('price') }}"
               value="{{ old('price', $item?->price ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>

</x-form-card>
