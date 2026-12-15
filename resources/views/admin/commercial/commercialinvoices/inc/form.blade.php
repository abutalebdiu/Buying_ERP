{{--
    Add / edit form for Commercial Invoices. The rules live in App\Http\Requests\Admin\Commercial\CommercialInvoiceRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Commercial Invoice') : __('Add New Commercial Invoice')"
             :action="$item ? route('admin.commercialinvoice.update', $item->id) : route('admin.commercialinvoice.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.commercialinvoice.index')"
             back-label="Commercial Invoices"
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

    <x-form-field label="Shipment" name="shipment_id" width="col-12 col-md-4" required>
        <select id="shipment_id" name="shipment_id" class="form-select {{ $invalid('shipment_id') }}" required>
            <option value="">@lang('Select Shipment')</option>
            @foreach ($shipmentOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('shipment_id', $item?->shipment_id ?? request()->query('shipment_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Invoice Date" name="ci_date" width="col-12 col-md-4" required>
        <input type="date" id="ci_date" name="ci_date" class="form-control {{ $invalid('ci_date') }}"
               value="{{ old('ci_date', optional($item?->ci_date)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4" required>
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}" required>
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Exchange Rate" name="exchange_rate" width="col-12 col-md-4" required>
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? '1.000000') }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="Statement on origin (EU GSP / REX)" name="origin_statement" width="col-12" hint="Prints the REX statement on origin, with the REX number from General Setting. Ask the buyer first: EU, UK, Norway, Switzerland and Turkey buyers use it for lower duty.">
        <input type="hidden" name="origin_statement" value="0">
        <div class="form-check">
            <input type="checkbox" id="origin_statement" name="origin_statement" value="1" class="form-check-input {{ $invalid('origin_statement') }}" @checked((string) old('origin_statement', (int) ($item?->origin_statement ?? 0)) === '1')>
            <label class="form-check-label" for="origin_statement">@lang('Print the statement on origin on this invoice')</label>
        </div>
        @if (! gs('rex_no'))<small class="text-warning d-block">@lang('No REX number in General Setting yet; the statement is printed only once it is there.')</small>@endif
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
