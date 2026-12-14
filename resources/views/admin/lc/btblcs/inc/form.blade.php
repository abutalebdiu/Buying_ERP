{{--
    Add / edit form for BTB LCs. The rules live in App\Http\Requests\Admin\Lc\BtbLcRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit BTB LC') : __('Add New BTB LC')"
             :action="$item ? route('admin.btblc.update', $item->id) : route('admin.btblc.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.btblc.index')"
             back-label="BTB LCs"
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

    <x-form-field label="BTB LC No." name="btb_no" width="col-12 col-md-4" required>
        <input type="text" id="btb_no" name="btb_no" class="form-control {{ $invalid('btb_no') }}"
               value="{{ old('btb_no', $item?->btb_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Master LC" name="master_lc_id" width="col-12 col-md-4">
        <select id="master_lc_id" name="master_lc_id" class="form-select {{ $invalid('master_lc_id') }}">
            <option value="">@lang('Select Master LC')</option>
            @foreach ($masterLcOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('master_lc_id', $item?->master_lc_id ?? request()->query('master_lc_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Sales Contract" name="sales_contract_id" width="col-12 col-md-4">
        <select id="sales_contract_id" name="sales_contract_id" class="form-select {{ $invalid('sales_contract_id') }}">
            <option value="">@lang('Select Sales Contract')</option>
            @foreach ($salesContractOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('sales_contract_id', $item?->sales_contract_id ?? request()->query('sales_contract_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Supplier (Beneficiary)" name="supplier_id" width="col-12 col-md-4" required>
        <select id="supplier_id" name="supplier_id" class="form-select {{ $invalid('supplier_id') }}" required>
            <option value="">@lang('Select Supplier (Beneficiary)')</option>
            @foreach ($supplierOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('supplier_id', $item?->supplier_id ?? request()->query('supplier_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Our Bank Account" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Our Bank Account')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Rate to BDT" name="exchange_rate" width="col-12 col-md-4" required>
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? '1.000000') }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="BTB Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? '0.0000') }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Margin %" name="margin_pct" width="col-12 col-md-4" required>
        <input type="number" id="margin_pct" name="margin_pct" class="form-control {{ $invalid('margin_pct') }}"
               value="{{ old('margin_pct', $item?->margin_pct ?? '0.0000') }}" required step="0.0001" min="0" max="100">
    </x-form-field>


    <x-form-field label="Opening Date" name="issued_on" width="col-12 col-md-4" required>
        <input type="date" id="issued_on" name="issued_on" class="form-control {{ $invalid('issued_on') }}"
               value="{{ old('issued_on', optional($item?->issued_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Expiry Date" name="expires_on" width="col-12 col-md-4" required>
        <input type="date" id="expires_on" name="expires_on" class="form-control {{ $invalid('expires_on') }}"
               value="{{ old('expires_on', optional($item?->expires_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Usance Days" name="usance_days" width="col-12 col-md-4">
        <input type="number" id="usance_days" name="usance_days" class="form-control {{ $invalid('usance_days') }}"
               value="{{ old('usance_days', $item?->usance_days ?? null) }}" min="1">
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
