{{--
    Add / edit form for Credit & Debit Notes. The rules live in App\Http\Requests\Admin\Claim\CreditDebitNoteRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Credit / Debit Note') : __('Add New Credit / Debit Note')"
             :action="$item ? route('admin.creditdebitnote.update', $item->id) : route('admin.creditdebitnote.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.creditdebitnote.index')"
             back-label="Credit & Debit Notes"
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

    <x-form-field label="Note" name="note_type" width="col-12 col-md-4" required>
        <select id="note_type" name="note_type" class="form-select {{ $invalid('note_type') }}" required>
            <option value="">@lang('Select Note')</option>
            @foreach (['credit' => 'Credit note', 'debit' => 'Debit note'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('note_type', $item?->note_type ?? request()->query('note_type', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="To Party" name="party_id" width="col-12 col-md-4" required>
        <select id="party_id" name="party_id" class="form-select {{ $invalid('party_id') }}" required>
            <option value="">@lang('Select To Party')</option>
            @foreach ($partyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('party_id', $item?->party_id ?? request()->query('party_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Issue Date" name="issued_on" width="col-12 col-md-4" required>
        <input type="date" id="issued_on" name="issued_on" class="form-control {{ $invalid('issued_on') }}"
               value="{{ old('issued_on', optional($item?->issued_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Buyer Claim" name="buyer_claim_id" width="col-12 col-md-4">
        <select id="buyer_claim_id" name="buyer_claim_id" class="form-select {{ $invalid('buyer_claim_id') }}">
            <option value="">@lang('Select Buyer Claim')</option>
            @foreach ($buyerClaimOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_claim_id', $item?->buyer_claim_id ?? request()->query('buyer_claim_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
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


    <x-form-field label="Currency (blank: from the record)" name="currency_id" width="col-12 col-md-4">
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}">
            <option value="">@lang('Select Currency (blank: from the record)')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Rate to BDT" name="exchange_rate" width="col-12 col-md-4" required>
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? request()->query('exchange_rate', '1.000000')) }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? request()->query('amount', '0.0000')) }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Reason" name="reason" width="col-12" required>
        <textarea id="reason" name="reason" rows="3" class="form-control {{ $invalid('reason') }}" required>{{ old('reason', $item?->reason ?? request()->query('reason', null)) }}</textarea>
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
