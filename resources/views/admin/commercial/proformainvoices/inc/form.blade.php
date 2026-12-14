{{--
    Add / edit form for Proforma Invoices. The rules live in App\Http\Requests\Admin\Commercial\ProformaInvoiceRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Proforma Invoice') : __('Add New Proforma Invoice')"
             :action="$item ? route('admin.proformainvoice.update', $item->id) : route('admin.proformainvoice.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.proformainvoice.index')"
             back-label="Proforma Invoices"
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


    <x-form-field label="Order" name="order_id" width="col-12 col-md-4" required>
        <select id="order_id" name="order_id" class="form-select {{ $invalid('order_id') }}" required>
            <option value="">@lang('Select Order')</option>
            @foreach ($orderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_id', $item?->order_id ?? request()->query('order_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="PI Date" name="pi_date" width="col-12 col-md-4" required>
        <input type="date" id="pi_date" name="pi_date" class="form-control {{ $invalid('pi_date') }}"
               value="{{ old('pi_date', optional($item?->pi_date)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Valid Until" name="valid_until" width="col-12 col-md-4">
        <input type="date" id="valid_until" name="valid_until" class="form-control {{ $invalid('valid_until') }}"
               value="{{ old('valid_until', optional($item?->valid_until)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4">
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}">
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Exchange Rate" name="exchange_rate" width="col-12 col-md-4">
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? '1.000000') }}" step="0.000001" min="0">
    </x-form-field>


    <x-form-field label="PI Total" name="total" width="col-12 col-md-4">
        <input type="number" id="total" name="total" class="form-control {{ $invalid('total') }}"
               value="{{ old('total', $item?->total ?? '0.0000') }}" step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Incoterm" name="incoterm_id" width="col-12 col-md-4">
        <select id="incoterm_id" name="incoterm_id" class="form-select {{ $invalid('incoterm_id') }}">
            <option value="">@lang('Select Incoterm')</option>
            @foreach ($incotermOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('incoterm_id', $item?->incoterm_id ?? request()->query('incoterm_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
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
