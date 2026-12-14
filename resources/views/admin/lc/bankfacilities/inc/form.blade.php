{{--
    Add / edit form for Bank Limits. The rules live in App\Http\Requests\Admin\Lc\BankFacilityRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Bank Limit') : __('Add New Bank Limit')"
             :action="$item ? route('admin.bankfacility.update', $item->id) : route('admin.bankfacility.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.bankfacility.index')"
             back-label="Bank Limits"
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

    <x-form-field label="Bank" name="bank_name" width="col-12 col-md-4" required>
        <input type="text" id="bank_name" name="bank_name" class="form-control {{ $invalid('bank_name') }}"
               value="{{ old('bank_name', $item?->bank_name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Our Bank Account" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Our Bank Account')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Limit Type" name="facility_type" width="col-12 col-md-4" required>
        <select id="facility_type" name="facility_type" class="form-select {{ $invalid('facility_type') }}" required>
            <option value="">@lang('Select Limit Type')</option>
            @foreach (['pc' => 'Packing credit (PC)', 'edf' => 'Export Development Fund (EDF)', 'btb' => 'Back-to-back LC limit', 'fbp' => 'Foreign bill purchase (FBP)', 'od' => 'Overdraft (OD)', 'cc' => 'Cash credit (CC)', 'ltr' => 'Loan against trust receipt (LTR)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('facility_type', $item?->facility_type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Limit" name="limit_amount" width="col-12 col-md-4" required>
        <input type="number" id="limit_amount" name="limit_amount" class="form-control {{ $invalid('limit_amount') }}"
               value="{{ old('limit_amount', $item?->limit_amount ?? '0.0000') }}" required step="0.0001" min="0.01">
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


    <x-form-field label="Valid Until" name="valid_until" width="col-12 col-md-4" required>
        <input type="date" id="valid_until" name="valid_until" class="form-control {{ $invalid('valid_until') }}"
               value="{{ old('valid_until', optional($item?->valid_until)->format('Y-m-d')) }}" required>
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
