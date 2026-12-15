{{--
    Add / edit form for Export LCs. The rules live in App\Http\Requests\Admin\Lc\LcRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit LC') : __('Add New LC')"
             :action="$item ? route('admin.lc.update', $item->id) : route('admin.lc.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.lc.index')"
             back-label="Export LCs"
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

    <x-form-field label="LC No." name="lc_no" width="col-12 col-md-4" required>
        <input type="text" id="lc_no" name="lc_no" class="form-control {{ $invalid('lc_no') }}"
               value="{{ old('lc_no', $item?->lc_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="LC Kind" name="kind" width="col-12 col-md-4" required>
        <select id="kind" name="kind" class="form-select {{ $invalid('kind') }}" required>
            <option value="">@lang('Select LC Kind')</option>
            @foreach (['export' => 'Export LC from the buyer', 'transferable' => 'Transferable export LC', 'transferred' => 'Transferred to the factory'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('kind', $item?->kind ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Own LC (in our books)" name="is_own" width="col-12 col-md-4" required>
        <select id="is_own" name="is_own" class="form-select {{ $invalid('is_own') }}" required>
            <option value="1" @selected((string) (int) old('is_own', $item ? (int) $item->is_own : 0) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('is_own', $item ? (int) $item->is_own : 0) === '0')>@lang('No')</option>
        </select>
    </x-form-field>


    <x-form-field label="Buyer (Applicant)" name="buyer_id" width="col-12 col-md-4" required>
        <select id="buyer_id" name="buyer_id" class="form-select {{ $invalid('buyer_id') }}" required>
            <option value="">@lang('Select Buyer (Applicant)')</option>
            @foreach ($buyerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_id', $item?->buyer_id ?? request()->query('buyer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Beneficiary Factory" name="beneficiary_id" width="col-12 col-md-4">
        <select id="beneficiary_id" name="beneficiary_id" class="form-select {{ $invalid('beneficiary_id') }}">
            <option value="">@lang('Select Beneficiary Factory')</option>
            @foreach ($beneficiaryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('beneficiary_id', $item?->beneficiary_id ?? request()->query('beneficiary_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Issuing Bank" name="issuing_bank" width="col-12 col-md-4" required>
        <input type="text" id="issuing_bank" name="issuing_bank" class="form-control {{ $invalid('issuing_bank') }}"
               value="{{ old('issuing_bank', $item?->issuing_bank ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Our Bank Account (Lien)" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Our Bank Account (Lien)')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Payment" name="lc_type" width="col-12 col-md-4" required>
        <select id="lc_type" name="lc_type" class="form-select {{ $invalid('lc_type') }}" required>
            <option value="">@lang('Select Payment')</option>
            @foreach (['sight' => 'At sight', 'usance' => 'Usance (acceptance)', 'deferred' => 'Deferred payment', 'upas' => 'UPAS (usance payable at sight)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('lc_type', $item?->lc_type ?? null) === (string) $option)>@lang($optionLabel)</option>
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


    <x-form-field label="LC Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? '0.0000') }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Freight in LC Value" name="freight_amount" width="col-12 col-md-4" required>
        <input type="number" id="freight_amount" name="freight_amount" class="form-control {{ $invalid('freight_amount') }}"
               value="{{ old('freight_amount', $item?->freight_amount ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Insurance in LC Value" name="insurance_amount" width="col-12 col-md-4" required>
        <input type="number" id="insurance_amount" name="insurance_amount" class="form-control {{ $invalid('insurance_amount') }}"
               value="{{ old('insurance_amount', $item?->insurance_amount ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Commission in LC Value" name="commission_amount" width="col-12 col-md-4" required>
        <input type="number" id="commission_amount" name="commission_amount" class="form-control {{ $invalid('commission_amount') }}"
               value="{{ old('commission_amount', $item?->commission_amount ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Tolerance %" name="tolerance_pct" width="col-12 col-md-4" required>
        <input type="number" id="tolerance_pct" name="tolerance_pct" class="form-control {{ $invalid('tolerance_pct') }}"
               value="{{ old('tolerance_pct', $item?->tolerance_pct ?? '0.0000') }}" required step="0.0001" min="0" max="10">
    </x-form-field>


    <x-form-field label="Issue Date" name="issued_on" width="col-12 col-md-4" required>
        <input type="date" id="issued_on" name="issued_on" class="form-control {{ $invalid('issued_on') }}"
               value="{{ old('issued_on', optional($item?->issued_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Expiry Date" name="expires_on" width="col-12 col-md-4" required>
        <input type="date" id="expires_on" name="expires_on" class="form-control {{ $invalid('expires_on') }}"
               value="{{ old('expires_on', optional($item?->expires_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Last Shipment Date" name="last_ship_on" width="col-12 col-md-4" required>
        <input type="date" id="last_ship_on" name="last_ship_on" class="form-control {{ $invalid('last_ship_on') }}"
               value="{{ old('last_ship_on', optional($item?->last_ship_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Presentation Days" name="presentation_days" width="col-12 col-md-4">
        <input type="number" id="presentation_days" name="presentation_days" class="form-control {{ $invalid('presentation_days') }}"
               value="{{ old('presentation_days', $item?->presentation_days ?? null) }}" min="1" max="60">
    </x-form-field>


    <x-form-field label="Partial Shipment Allowed" name="partial_allowed" width="col-12 col-md-4" required>
        <select id="partial_allowed" name="partial_allowed" class="form-select {{ $invalid('partial_allowed') }}" required>
            <option value="1" @selected((string) (int) old('partial_allowed', $item ? (int) $item->partial_allowed : 1) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('partial_allowed', $item ? (int) $item->partial_allowed : 1) === '0')>@lang('No')</option>
        </select>
    </x-form-field>


    <x-form-field label="Transhipment Allowed" name="transship_allowed" width="col-12 col-md-4" required>
        <select id="transship_allowed" name="transship_allowed" class="form-select {{ $invalid('transship_allowed') }}" required>
            <option value="1" @selected((string) (int) old('transship_allowed', $item ? (int) $item->transship_allowed : 1) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('transship_allowed', $item ? (int) $item->transship_allowed : 1) === '0')>@lang('No')</option>
        </select>
    </x-form-field>


    <x-form-field label="Payment Term" name="payment_term_id" width="col-12 col-md-4">
        <select id="payment_term_id" name="payment_term_id" class="form-select {{ $invalid('payment_term_id') }}">
            <option value="">@lang('Select Payment Term')</option>
            @foreach ($paymentTermOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('payment_term_id', $item?->payment_term_id ?? request()->query('payment_term_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Usance Days" name="usance_days" width="col-12 col-md-4">
        <input type="number" id="usance_days" name="usance_days" class="form-control {{ $invalid('usance_days') }}"
               value="{{ old('usance_days', $item?->usance_days ?? null) }}" min="1" max="360">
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
