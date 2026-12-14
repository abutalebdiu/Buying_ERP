{{--
    Add / edit form for Cash Forecasts. The rules live in App\Http\Requests\Admin\Budget\CashForecastRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Cash Forecast') : __('Add New Cash Forecast')"
             :action="$item ? route('admin.cashforecast.update', $item->id) : route('admin.cashforecast.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.cashforecast.index')"
             back-label="Cash Forecasts"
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

    <x-form-field label="Expected On" name="forecast_on" width="col-12 col-md-4" required>
        <input type="date" id="forecast_on" name="forecast_on" class="form-control {{ $invalid('forecast_on') }}"
               value="{{ old('forecast_on', optional($item?->forecast_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Bank Account (optional)" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Bank Account (optional)')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="In or Out" name="direction" width="col-12 col-md-4" required>
        <select id="direction" name="direction" class="form-select {{ $invalid('direction') }}" required>
            <option value="">@lang('Select In or Out')</option>
            @foreach (['in' => 'Money in', 'out' => 'Money out'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('direction', $item?->direction ?? request()->query('direction', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="What It Is" name="description" width="col-12 col-md-4" required>
        <input type="text" id="description" name="description" class="form-control {{ $invalid('description') }}"
               value="{{ old('description', $item?->description ?? request()->query('description', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? request()->query('amount', '0.0000')) }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4" required>
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}" required>
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Rate to BDT" name="exchange_rate" width="col-12 col-md-4" required>
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? request()->query('exchange_rate', '1.000000')) }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="Probability (%)" name="probability" width="col-12 col-md-4" required>
        <input type="number" id="probability" name="probability" class="form-control {{ $invalid('probability') }}"
               value="{{ old('probability', $item?->probability ?? request()->query('probability', '0.0000')) }}" required step="0.0001" min="1" max="100">
    </x-form-field>


    <x-form-field label="Settled On (blank: still expected)" name="settled_on" width="col-12 col-md-4">
        <input type="date" id="settled_on" name="settled_on" class="form-control {{ $invalid('settled_on') }}"
               value="{{ old('settled_on', optional($item?->settled_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12">
        <textarea id="remarks" name="remarks" rows="3" class="form-control {{ $invalid('remarks') }}">{{ old('remarks', $item?->remarks ?? request()->query('remarks', null)) }}</textarea>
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
