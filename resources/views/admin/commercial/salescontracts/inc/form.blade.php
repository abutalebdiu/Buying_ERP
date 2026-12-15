{{--
    Add / edit form for Sales Contracts. The rules live in App\Http\Requests\Admin\Commercial\SalesContractRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Sales Contract') : __('Add New Sales Contract')"
             :action="$item ? route('admin.salescontract.update', $item->id) : route('admin.salescontract.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.salescontract.index')"
             back-label="Sales Contracts"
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

    <x-form-field label="Buyer" name="buyer_id" width="col-12 col-md-4" required>
        <select id="buyer_id" name="buyer_id" class="form-select {{ $invalid('buyer_id') }}" required>
            <option value="">@lang('Select Buyer')</option>
            @foreach ($buyerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_id', $item?->buyer_id ?? request()->query('buyer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Contract Date" name="contract_on" width="col-12 col-md-4" required>
        <input type="date" id="contract_on" name="contract_on" class="form-control {{ $invalid('contract_on') }}"
               value="{{ old('contract_on', optional($item?->contract_on)->format('Y-m-d')) }}" required>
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


    <x-form-field label="Contract Value" name="value" width="col-12 col-md-4" required>
        <input type="number" id="value" name="value" class="form-control {{ $invalid('value') }}"
               value="{{ old('value', $item?->value ?? '0.0000') }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Tolerance (%)" name="tolerance_pct" width="col-12 col-md-4" required>
        <input type="number" id="tolerance_pct" name="tolerance_pct" class="form-control {{ $invalid('tolerance_pct') }}"
               value="{{ old('tolerance_pct', $item?->tolerance_pct ?? '0.0000') }}" required step="0.0001" min="0" max="10">
    </x-form-field>


    <x-form-field label="Payment Term" name="payment_term_id" width="col-12 col-md-4">
        <select id="payment_term_id" name="payment_term_id" class="form-select {{ $invalid('payment_term_id') }}">
            <option value="">@lang('Select Payment Term')</option>
            @foreach ($paymentTermOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('payment_term_id', $item?->payment_term_id ?? request()->query('payment_term_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Expires On" name="expires_on" width="col-12 col-md-4" required>
        <input type="date" id="expires_on" name="expires_on" class="form-control {{ $invalid('expires_on') }}"
               value="{{ old('expires_on', optional($item?->expires_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="UD No." name="ud_no" width="col-12 col-md-4" hint="Utilisation Declaration (BGMEA e-UD). For a factory's LC, the factory's UD.">
        <input type="text" id="ud_no" name="ud_no" maxlength="60" class="form-control {{ $invalid('ud_no') }}" value="{{ old('ud_no', $item?->ud_no ?? null) }}">
    </x-form-field>

    <x-form-field label="UD Date" name="ud_date" width="col-12 col-md-4">
        <input type="date" id="ud_date" name="ud_date" class="form-control {{ $invalid('ud_date') }}" value="{{ old('ud_date', optional($item?->ud_date)->format('Y-m-d')) }}">
    </x-form-field>

    <x-form-field label="UD Amendment" name="ud_amendment" width="col-12 col-md-4">
        <input type="text" id="ud_amendment" name="ud_amendment" maxlength="60" class="form-control {{ $invalid('ud_amendment') }}" value="{{ old('ud_amendment', $item?->ud_amendment ?? null) }}">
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
