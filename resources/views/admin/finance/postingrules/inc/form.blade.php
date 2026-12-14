{{--
    Add / edit form for Posting Rules. The rules live in App\Http\Requests\Admin\Finance\PostingRuleRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Posting Rule') : __('Add New Posting Rule')"
             :action="$item ? route('admin.postingrule.update', $item->id) : route('admin.postingrule.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.postingrule.index')"
             back-label="Posting Rules"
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

    <x-form-field label="Event" name="event" width="col-12 col-md-4" required>
        <select id="event" name="event" class="form-select {{ $invalid('event') }}" required>
            <option value="">@lang('Select Event')</option>
            @foreach (['export_invoice' => 'Commercial invoice made final (export bill owed by the buyer)', 'factory_payable' => 'Factory payable recorded (pass-through, D04)', 'factory_paid' => 'Factory paid directly from a bank account', 'commission_accrual' => 'Commission invoice, income at shipment (IFRS 15 setting only)', 'commission_received' => 'Commission money received, income on receipt (D05 default)', 'commission_collected' => 'Commission money received against an invoice already booked (IFRS 15 setting)', 'commission_kept' => 'Commission kept out of export money (pass-through, income on receipt)', 'commission_credit_note' => 'Credit note against a booked commission invoice (IFRS 15 setting)', 'export_realized' => 'Export money received in the bank', 'bank_charges' => 'Bank charges taken out of money received', 'export_short' => 'Export money short (written off)', 'fx_gain' => 'Exchange gain on settling a foreign amount', 'fx_loss' => 'Exchange loss on settling a foreign amount', 'dist_factory' => 'Export money paid to the factory', 'dist_btb' => 'Export money paid for a BTB bill', 'dist_pc' => 'Export money used to repay packing credit', 'dist_margin' => 'Export money kept as BTB margin', 'dist_erq' => 'Export money moved to the ERQ account', 'dist_ait' => 'AIT deducted at source from export money', 'btb_accepted' => 'BTB bill accepted (own BTB LC, D08)', 'btb_paid' => 'BTB bill paid at maturity from the LC bank account', 'packing_credit' => 'Packing credit or EDF loan received', 'freight_bill' => 'Freight, C&F or transport bill', 'freight_paid' => 'Freight bill paid', 'claim_credit_note' => 'Credit note to the buyer for a claim', 'factory_debit_note' => 'Debit note to the factory', 'recovery_payable' => 'Claim recovered by cutting the factory payable', 'recovery_cash' => 'Claim money paid by the factory', 'fx_revaluation_gain' => 'Month-end revaluation gain', 'fx_revaluation_loss' => 'Month-end revaluation loss'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('event', $item?->event ?? request()->query('event', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Business Model" name="business_model" width="col-12 col-md-4" required>
        <select id="business_model" name="business_model" class="form-select {{ $invalid('business_model') }}" required>
            <option value="">@lang('Select Business Model')</option>
            @foreach (['any' => 'Any', 'agency' => 'Buying house commission', 'direct' => 'Direct export'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('business_model', $item?->business_model ?? request()->query('business_model', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Money Path" name="money_path" width="col-12 col-md-4" required>
        <select id="money_path" name="money_path" class="form-select {{ $invalid('money_path') }}" required>
            <option value="">@lang('Select Money Path')</option>
            @foreach (['any' => 'Any', 'pass_through' => 'Full payment through buying house', 'commission_only' => 'Commission only'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('money_path', $item?->money_path ?? request()->query('money_path', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Debit Ledger (blank: from the record)" name="debit_ledger_id" width="col-12 col-md-4">
        <select id="debit_ledger_id" name="debit_ledger_id" class="form-select {{ $invalid('debit_ledger_id') }}">
            <option value="">@lang('Select Debit Ledger (blank: from the record)')</option>
            @foreach ($debitLedgerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('debit_ledger_id', $item?->debit_ledger_id ?? request()->query('debit_ledger_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Credit Ledger (blank: from the record)" name="credit_ledger_id" width="col-12 col-md-4">
        <select id="credit_ledger_id" name="credit_ledger_id" class="form-select {{ $invalid('credit_ledger_id') }}">
            <option value="">@lang('Select Credit Ledger (blank: from the record)')</option>
            @foreach ($creditLedgerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('credit_ledger_id', $item?->credit_ledger_id ?? request()->query('credit_ledger_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Description" name="description" width="col-12 col-md-4">
        <input type="text" id="description" name="description" class="form-control {{ $invalid('description') }}"
               value="{{ old('description', $item?->description ?? request()->query('description', null)) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Rule Is On" name="is_active" width="col-12 col-md-4" required>
        <select id="is_active" name="is_active" class="form-select {{ $invalid('is_active') }}" required>
            <option value="1" @selected((string) (int) old('is_active', $item ? (int) $item->is_active : 0) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('is_active', $item ? (int) $item->is_active : 0) === '0')>@lang('No')</option>
        </select>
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
