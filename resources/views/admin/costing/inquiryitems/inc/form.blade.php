{{--
    Add / edit form for Inquiry Items. The rules live in App\Http\Requests\Admin\Costing\InquiryItemRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Inquiry Item') : __('Add New Inquiry Item')"
             :action="$item ? route('admin.inquiryitem.update', $item->id) : route('admin.inquiryitem.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.inquiryitem.index')"
             back-label="Inquiry Items"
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

    <x-form-field label="Inquiry" name="inquiry_id" width="col-12 col-md-4" required>
        <select id="inquiry_id" name="inquiry_id" class="form-select {{ $invalid('inquiry_id') }}" required>
            <option value="">@lang('Select Inquiry')</option>
            @foreach ($inquiryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('inquiry_id', $item?->inquiry_id ?? request()->query('inquiry_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Style" name="style_id" width="col-12 col-md-4" required>
        <select id="style_id" name="style_id" class="form-select {{ $invalid('style_id') }}" required>
            <option value="">@lang('Select Style')</option>
            @foreach ($styleOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('style_id', $item?->style_id ?? request()->query('style_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Qty" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="1">
    </x-form-field>


    <x-form-field label="UOM" name="uom_id" width="col-12 col-md-4" required>
        <select id="uom_id" name="uom_id" class="form-select {{ $invalid('uom_id') }}" required>
            <option value="">@lang('Select UOM')</option>
            @foreach ($uomOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('uom_id', $item?->uom_id ?? request()->query('uom_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Target Price" name="target_price" width="col-12 col-md-4" required>
        <input type="number" id="target_price" name="target_price" class="form-control {{ $invalid('target_price') }}"
               value="{{ old('target_price', $item?->target_price ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>

</x-form-card>
