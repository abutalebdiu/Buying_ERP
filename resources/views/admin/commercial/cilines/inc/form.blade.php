{{--
    Add / edit form for CI Lines. The rules live in App\Http\Requests\Admin\Commercial\CiLineRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit CI Line') : __('Add New CI Line')"
             :action="$item ? route('admin.ciline.update', $item->id) : route('admin.ciline.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.ciline.index')"
             back-label="CI Lines"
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

    <x-form-field label="Commercial Invoice" name="commercial_invoice_id" width="col-12 col-md-4" required>
        <select id="commercial_invoice_id" name="commercial_invoice_id" class="form-select {{ $invalid('commercial_invoice_id') }}" required>
            <option value="">@lang('Select Commercial Invoice')</option>
            @foreach ($commercialInvoiceOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('commercial_invoice_id', $item?->commercial_invoice_id ?? request()->query('commercial_invoice_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    @include('admin.commercial.fields.shipment-line', ['item' => $item ?? null])

    <x-form-field label="Description" name="description" width="col-12 col-md-4">
        <input type="text" id="description" name="description" class="form-control {{ $invalid('description') }}"
               value="{{ old('description', $item?->description ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="HS Code" name="hs_code_id" width="col-12 col-md-4">
        <select id="hs_code_id" name="hs_code_id" class="form-select {{ $invalid('hs_code_id') }}">
            <option value="">@lang('Select HS Code')</option>
            @foreach ($hsCodeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('hs_code_id', $item?->hs_code_id ?? request()->query('hs_code_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Qty" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="1">
    </x-form-field>


    <x-form-field label="Unit" name="uom_id" width="col-12 col-md-4">
        <select id="uom_id" name="uom_id" class="form-select {{ $invalid('uom_id') }}">
            <option value="">@lang('Select Unit')</option>
            @foreach ($uomOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('uom_id', $item?->uom_id ?? request()->query('uom_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Unit Price" name="unit_price" width="col-12 col-md-4">
        <input type="number" id="unit_price" name="unit_price" class="form-control {{ $invalid('unit_price') }}"
               value="{{ old('unit_price', $item?->unit_price ?? '0.0000') }}" step="0.0001" min="0">
    </x-form-field>

</x-form-card>
