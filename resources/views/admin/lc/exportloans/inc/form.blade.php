{{--
    Add / edit form for Packing Credit & EDF. The rules live in App\Http\Requests\Admin\Lc\ExportLoanRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Export Loan') : __('Add New Export Loan')"
             :action="$item ? route('admin.exportloan.update', $item->id) : route('admin.exportloan.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.exportloan.index')"
             back-label="Packing Credit & EDF"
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

    <x-form-field label="Bank Limit" name="bank_facility_id" width="col-12 col-md-4" required>
        <select id="bank_facility_id" name="bank_facility_id" class="form-select {{ $invalid('bank_facility_id') }}" required>
            <option value="">@lang('Select Bank Limit')</option>
            @foreach ($bankFacilityOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('bank_facility_id', $item?->bank_facility_id ?? request()->query('bank_facility_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Export LC" name="lc_id" width="col-12 col-md-4">
        <select id="lc_id" name="lc_id" class="form-select {{ $invalid('lc_id') }}">
            <option value="">@lang('Select Export LC')</option>
            @foreach ($lcOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('lc_id', $item?->lc_id ?? request()->query('lc_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Disbursed On" name="disbursed_on" width="col-12 col-md-4" required>
        <input type="date" id="disbursed_on" name="disbursed_on" class="form-control {{ $invalid('disbursed_on') }}"
               value="{{ old('disbursed_on', optional($item?->disbursed_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Loan Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? '0.0000') }}" required step="0.0001" min="0.01">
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


    <x-form-field label="Interest %" name="interest_rate" width="col-12 col-md-4" required>
        <input type="number" id="interest_rate" name="interest_rate" class="form-control {{ $invalid('interest_rate') }}"
               value="{{ old('interest_rate', $item?->interest_rate ?? '0.0000') }}" required step="0.0001" min="0" max="30">
    </x-form-field>


    <x-form-field label="Due On" name="due_on" width="col-12 col-md-4" required>
        <input type="date" id="due_on" name="due_on" class="form-control {{ $invalid('due_on') }}"
               value="{{ old('due_on', optional($item?->due_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Adjusted from Proceeds" name="adjusted_amount" width="col-12 col-md-4" required>
        <input type="number" id="adjusted_amount" name="adjusted_amount" class="form-control {{ $invalid('adjusted_amount') }}"
               value="{{ old('adjusted_amount', $item?->adjusted_amount ?? '0.0000') }}" required step="0.0001">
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
