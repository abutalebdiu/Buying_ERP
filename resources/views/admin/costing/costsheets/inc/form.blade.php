{{--
    Add / edit form for Cost Sheets. The rules live in App\Http\Requests\Admin\Costing\CostSheetRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Cost Sheet') : __('Add New Cost Sheet')"
             :action="$item ? route('admin.costsheet.update', $item->id) : route('admin.costsheet.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.costsheet.index')"
             back-label="Cost Sheets"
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

    <x-form-field label="Code" name="code" width="col-12 col-md-4" required>
        <input type="text" id="code" name="code" class="form-control {{ $invalid('code') }}"
               value="{{ old('code', $item?->code ?? null) }}" required maxlength="30">
    </x-form-field>


    <x-form-field label="Style" name="style_id" width="col-12 col-md-4" required>
        <select id="style_id" name="style_id" class="form-select {{ $invalid('style_id') }}" required>
            <option value="">@lang('Select Style')</option>
            @foreach ($styleOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('style_id', $item?->style_id ?? request()->query('style_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Buyer" name="buyer_id" width="col-12 col-md-4" required>
        <select id="buyer_id" name="buyer_id" class="form-select {{ $invalid('buyer_id') }}" required>
            <option value="">@lang('Select Buyer')</option>
            @foreach ($buyerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_id', $item?->buyer_id ?? request()->query('buyer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Business Model" name="business_model" width="col-12 col-md-4" required>
        <select id="business_model" name="business_model" class="form-select {{ $invalid('business_model') }}" required>
            <option value="">@lang('Select Business Model')</option>
            @foreach (['commission' => 'Buying house commission', 'direct_export' => 'Direct export'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('business_model', $item?->business_model ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4" required>
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}" required>
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Exchange Rate" name="exchange_rate" width="col-12 col-md-4" required>
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? '1.000000') }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="Order Qty" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="1">
    </x-form-field>


    <x-form-field label="Factory Price" name="factory_price" width="col-12 col-md-4" required>
        <input type="number" id="factory_price" name="factory_price" class="form-control {{ $invalid('factory_price') }}"
               value="{{ old('factory_price', $item?->factory_price ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Commission Basis" name="commission_basis" width="col-12 col-md-4">
        <select id="commission_basis" name="commission_basis" class="form-select {{ $invalid('commission_basis') }}">
            <option value="">@lang('Select Commission Basis')</option>
            @foreach (['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('commission_basis', $item?->commission_basis ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Commission Rate" name="commission_rate" width="col-12 col-md-4" required>
        <input type="number" id="commission_rate" name="commission_rate" class="form-control {{ $invalid('commission_rate') }}"
               value="{{ old('commission_rate', $item?->commission_rate ?? '0.000000') }}" required step="0.000001" min="0">
    </x-form-field>


    <x-form-field label="Buyer Target Price" name="target_price" width="col-12 col-md-4" required>
        <input type="number" id="target_price" name="target_price" class="form-control {{ $invalid('target_price') }}"
               value="{{ old('target_price', $item?->target_price ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Final FOB Price" name="final_price" width="col-12 col-md-4" required>
        <input type="number" id="final_price" name="final_price" class="form-control {{ $invalid('final_price') }}"
               value="{{ old('final_price', $item?->final_price ?? '0.0000') }}" required step="0.0001" min="0.0001">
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
