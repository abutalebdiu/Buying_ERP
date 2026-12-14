{{--
    Add / edit form for Export Money Received. The rules live in App\Http\Requests\Admin\Realization\RealizationRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Export Money') : __('Add New Export Money')"
             :action="$item ? route('admin.realization.update', $item->id) : route('admin.realization.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.realization.index')"
             back-label="Export Money Received"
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

    <x-form-field label="Commercial Invoice" name="commercial_invoice_id" width="col-12 col-md-4" required>
        <select id="commercial_invoice_id" name="commercial_invoice_id" class="form-select {{ $invalid('commercial_invoice_id') }}" required>
            <option value="">@lang('Select Commercial Invoice')</option>
            @foreach ($commercialInvoiceOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('commercial_invoice_id', $item?->commercial_invoice_id ?? request()->query('commercial_invoice_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Credited to Account" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Credited to Account')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Value Date" name="value_on" width="col-12 col-md-4" required>
        <input type="date" id="value_on" name="value_on" class="form-control {{ $invalid('value_on') }}"
               value="{{ old('value_on', optional($item?->value_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Rate to BDT" name="exchange_rate" width="col-12 col-md-4" required>
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? request()->query('exchange_rate', '1.000000')) }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="Money Received" name="realized_amount" width="col-12 col-md-4" required>
        <input type="number" id="realized_amount" name="realized_amount" class="form-control {{ $invalid('realized_amount') }}"
               value="{{ old('realized_amount', $item?->realized_amount ?? request()->query('realized_amount', '0.0000')) }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Short (written off)" name="short_amount" width="col-12 col-md-4" required>
        <input type="number" id="short_amount" name="short_amount" class="form-control {{ $invalid('short_amount') }}"
               value="{{ old('short_amount', $item?->short_amount ?? request()->query('short_amount', '0.0000')) }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Why Short" name="short_reason" width="col-12">
        <textarea id="short_reason" name="short_reason" rows="3" class="form-control {{ $invalid('short_reason') }}">{{ old('short_reason', $item?->short_reason ?? request()->query('short_reason', null)) }}</textarea>
    </x-form-field>


    <x-form-field label="Bank Charges" name="bank_charges" width="col-12 col-md-4" required>
        <input type="number" id="bank_charges" name="bank_charges" class="form-control {{ $invalid('bank_charges') }}"
               value="{{ old('bank_charges', $item?->bank_charges ?? request()->query('bank_charges', '0.0000')) }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="PRC No." name="prc_no" width="col-12 col-md-4">
        <input type="text" id="prc_no" name="prc_no" class="form-control {{ $invalid('prc_no') }}"
               value="{{ old('prc_no', $item?->prc_no ?? request()->query('prc_no', null)) }}" maxlength="191">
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
