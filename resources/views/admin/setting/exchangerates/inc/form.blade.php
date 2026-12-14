{{--
    Add / edit form for Exchange Rates. The rules live in App\Http\Requests\Admin\Setting\ExchangeRateRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Exchange Rate') : __('Add New Exchange Rate')"
             :action="$item ? route('admin.exchangerate.update', $item->id) : route('admin.exchangerate.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.exchangerate.index')"
             back-label="Exchange Rates"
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

    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4">
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}">
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? null) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Rate Date" name="rate_date" width="col-12 col-md-4">
        <input type="date" id="rate_date" name="rate_date" class="form-control {{ $invalid('rate_date') }}"
               value="{{ old('rate_date', optional($item?->rate_date)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Rate" name="rate" width="col-12 col-md-4" required>
        <input type="number" id="rate" name="rate" class="form-control {{ $invalid('rate') }}"
               value="{{ old('rate', $item?->rate ?? '0.000000') }}" required step="0.000001" min="0">
    </x-form-field>


    <x-form-field label="Buy Rate" name="buy_rate" width="col-12 col-md-4" required>
        <input type="number" id="buy_rate" name="buy_rate" class="form-control {{ $invalid('buy_rate') }}"
               value="{{ old('buy_rate', $item?->buy_rate ?? '0.000000') }}" required step="0.000001" min="0">
    </x-form-field>


    <x-form-field label="Sell Rate" name="sell_rate" width="col-12 col-md-4" required>
        <input type="number" id="sell_rate" name="sell_rate" class="form-control {{ $invalid('sell_rate') }}"
               value="{{ old('sell_rate', $item?->sell_rate ?? '0.000000') }}" required step="0.000001" min="0">
    </x-form-field>


    <x-form-field label="Source" name="source" width="col-12 col-md-4">
        <input type="text" id="source" name="source" class="form-control {{ $invalid('source') }}"
               value="{{ old('source', $item?->source ?? null) }}" maxlength="30">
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
