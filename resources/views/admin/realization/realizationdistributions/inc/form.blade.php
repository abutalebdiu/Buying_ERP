{{--
    Add / edit form for Money Shared Out. The rules live in App\Http\Requests\Admin\Realization\RealizationDistributionRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Money Share') : __('Add New Money Share')"
             :action="$item ? route('admin.realizationdistribution.update', $item->id) : route('admin.realizationdistribution.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.realizationdistribution.index')"
             back-label="Money Shared Out"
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

    <x-form-field label="Export Money" name="realization_id" width="col-12 col-md-4" required>
        <select id="realization_id" name="realization_id" class="form-select {{ $invalid('realization_id') }}" required>
            <option value="">@lang('Select Export Money')</option>
            @foreach ($realizationOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('realization_id', $item?->realization_id ?? request()->query('realization_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Goes To" name="head" width="col-12 col-md-4" required>
        <select id="head" name="head" class="form-select {{ $invalid('head') }}" required>
            <option value="">@lang('Select Goes To')</option>
            @foreach (['erq' => 'ERQ (retention quota) account', 'btb' => 'BTB bill paid', 'pc' => 'Packing credit repaid', 'margin' => 'BTB margin', 'factory' => 'Paid to the factory', 'commission' => 'Our commission', 'ait' => 'AIT deducted at source', 'fx' => 'Exchange difference', 'own' => 'Our account (balance)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('head', $item?->head ?? request()->query('head', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Bank Account" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Bank Account')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? request()->query('amount', '0.0000')) }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Commission Invoice" name="commission_invoice_id" width="col-12 col-md-4">
        <select id="commission_invoice_id" name="commission_invoice_id" class="form-select {{ $invalid('commission_invoice_id') }}">
            <option value="">@lang('Select Commission Invoice')</option>
            @foreach ($commissionInvoiceOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('commission_invoice_id', $item?->commission_invoice_id ?? request()->query('commission_invoice_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Factory Payable" name="factory_payable_id" width="col-12 col-md-4">
        <select id="factory_payable_id" name="factory_payable_id" class="form-select {{ $invalid('factory_payable_id') }}">
            <option value="">@lang('Select Factory Payable')</option>
            @foreach ($factoryPayableOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('factory_payable_id', $item?->factory_payable_id ?? request()->query('factory_payable_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="BTB Bill" name="btb_acceptance_id" width="col-12 col-md-4">
        <select id="btb_acceptance_id" name="btb_acceptance_id" class="form-select {{ $invalid('btb_acceptance_id') }}">
            <option value="">@lang('Select BTB Bill')</option>
            @foreach ($btbAcceptanceOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('btb_acceptance_id', $item?->btb_acceptance_id ?? request()->query('btb_acceptance_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Packing Credit / EDF" name="export_loan_id" width="col-12 col-md-4">
        <select id="export_loan_id" name="export_loan_id" class="form-select {{ $invalid('export_loan_id') }}">
            <option value="">@lang('Select Packing Credit / EDF')</option>
            @foreach ($exportLoanOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('export_loan_id', $item?->export_loan_id ?? request()->query('export_loan_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12 col-md-4">
        <input type="text" id="remarks" name="remarks" class="form-control {{ $invalid('remarks') }}"
               value="{{ old('remarks', $item?->remarks ?? request()->query('remarks', null)) }}" maxlength="191">
    </x-form-field>

</x-form-card>
