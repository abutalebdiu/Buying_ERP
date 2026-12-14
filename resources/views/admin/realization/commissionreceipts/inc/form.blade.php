{{--
    Add / edit form for Commission Received. The rules live in App\Http\Requests\Admin\Realization\CommissionReceiptRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Commission Received') : __('Add New Commission Received')"
             :action="$item ? route('admin.commissionreceipt.update', $item->id) : route('admin.commissionreceipt.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.commissionreceipt.index')"
             back-label="Commission Received"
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

    <x-form-field label="Received From" name="payer_id" width="col-12 col-md-4" required>
        <select id="payer_id" name="payer_id" class="form-select {{ $invalid('payer_id') }}" required>
            <option value="">@lang('Select Received From')</option>
            @foreach ($payerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('payer_id', $item?->payer_id ?? request()->query('payer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Into Bank Account" name="account_id" width="col-12 col-md-4" required>
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}" required>
            <option value="">@lang('Select Into Bank Account')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Received On" name="received_on" width="col-12 col-md-4" required>
        <input type="date" id="received_on" name="received_on" class="form-control {{ $invalid('received_on') }}"
               value="{{ old('received_on', optional($item?->received_on)->format('Y-m-d')) }}" required>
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


    <x-form-field label="Amount Received" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? request()->query('amount', '0.0000')) }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Bank Charges" name="bank_charges" width="col-12 col-md-4" required>
        <input type="number" id="bank_charges" name="bank_charges" class="form-control {{ $invalid('bank_charges') }}"
               value="{{ old('bank_charges', $item?->bank_charges ?? request()->query('bank_charges', '0.0000')) }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Bank Ref. / Swift No." name="bank_ref" width="col-12 col-md-4">
        <input type="text" id="bank_ref" name="bank_ref" class="form-control {{ $invalid('bank_ref') }}"
               value="{{ old('bank_ref', $item?->bank_ref ?? request()->query('bank_ref', null)) }}" maxlength="191">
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
