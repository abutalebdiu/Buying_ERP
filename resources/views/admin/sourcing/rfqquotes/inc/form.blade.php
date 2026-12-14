{{--
    Add / edit form for RFQ Quotes. The rules live in App\Http\Requests\Admin\Sourcing\RfqQuoteRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit RFQ Quote') : __('Add New RFQ Quote')"
             :action="$item ? route('admin.rfqquote.update', $item->id) : route('admin.rfqquote.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.rfqquote.index')"
             back-label="RFQ Quotes"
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

    <x-form-field label="RFQ" name="rfq_id" width="col-12 col-md-4" required>
        <select id="rfq_id" name="rfq_id" class="form-select {{ $invalid('rfq_id') }}" required>
            <option value="">@lang('Select RFQ')</option>
            @foreach ($rfqOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('rfq_id', $item?->rfq_id ?? request()->query('rfq_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Factory" name="factory_id" width="col-12 col-md-4" required>
        <select id="factory_id" name="factory_id" class="form-select {{ $invalid('factory_id') }}" required>
            <option value="">@lang('Select Factory')</option>
            @foreach ($factoryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('factory_id', $item?->factory_id ?? request()->query('factory_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Price / pc" name="price" width="col-12 col-md-4" required>
        <input type="number" id="price" name="price" class="form-control {{ $invalid('price') }}"
               value="{{ old('price', $item?->price ?? '0.0000') }}" required step="0.0001" min="0.0001">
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


    <x-form-field label="Lead Time (days)" name="lead_days" width="col-12 col-md-4" required>
        <input type="number" id="lead_days" name="lead_days" class="form-control {{ $invalid('lead_days') }}"
               value="{{ old('lead_days', $item?->lead_days ?? null) }}" required min="1" max="365">
    </x-form-field>


    <x-form-field label="Valid Until" name="valid_until" width="col-12 col-md-4" required>
        <input type="date" id="valid_until" name="valid_until" class="form-control {{ $invalid('valid_until') }}"
               value="{{ old('valid_until', optional($item?->valid_until)->format('Y-m-d')) }}" required>
    </x-form-field>

</x-form-card>
