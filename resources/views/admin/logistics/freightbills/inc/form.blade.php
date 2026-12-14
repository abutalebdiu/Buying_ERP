{{--
    Add / edit form for Freight Bills. The rules live in App\Http\Requests\Admin\Logistics\FreightBillRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Freight Bill') : __('Add New Freight Bill')"
             :action="$item ? route('admin.freightbill.update', $item->id) : route('admin.freightbill.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.freightbill.index')"
             back-label="Freight Bills"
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


    <x-form-field label="Billed By" name="vendor_id" width="col-12 col-md-4" required>
        <select id="vendor_id" name="vendor_id" class="form-select {{ $invalid('vendor_id') }}" required>
            <option value="">@lang('Select Billed By')</option>
            @foreach ($vendorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('vendor_id', $item?->vendor_id ?? request()->query('vendor_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Charge" name="cost_head_id" width="col-12 col-md-4" required>
        <select id="cost_head_id" name="cost_head_id" class="form-select {{ $invalid('cost_head_id') }}" required>
            <option value="">@lang('Select Charge')</option>
            @foreach ($costHeadOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('cost_head_id', $item?->cost_head_id ?? request()->query('cost_head_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Bill No." name="bill_no" width="col-12 col-md-4" required>
        <input type="text" id="bill_no" name="bill_no" class="form-control {{ $invalid('bill_no') }}"
               value="{{ old('bill_no', $item?->bill_no ?? request()->query('bill_no', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Bill Date" name="bill_on" width="col-12 col-md-4" required>
        <input type="date" id="bill_on" name="bill_on" class="form-control {{ $invalid('bill_on') }}"
               value="{{ old('bill_on', optional($item?->bill_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Due On" name="due_on" width="col-12 col-md-4">
        <input type="date" id="due_on" name="due_on" class="form-control {{ $invalid('due_on') }}"
               value="{{ old('due_on', optional($item?->due_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Bill Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? request()->query('amount', '0.0000')) }}" required step="0.0001" min="0.01">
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
               value="{{ old('exchange_rate', $item?->exchange_rate ?? request()->query('exchange_rate', '1.000000')) }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="Paid" name="paid_amount" width="col-12 col-md-4" required>
        <input type="number" id="paid_amount" name="paid_amount" class="form-control {{ $invalid('paid_amount') }}"
               value="{{ old('paid_amount', $item?->paid_amount ?? request()->query('paid_amount', '0.0000')) }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Paid On" name="paid_on" width="col-12 col-md-4">
        <input type="date" id="paid_on" name="paid_on" class="form-control {{ $invalid('paid_on') }}"
               value="{{ old('paid_on', optional($item?->paid_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Paid From Account" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Paid From Account')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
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
