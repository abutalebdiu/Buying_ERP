{{--
    Add / edit form for Tax Rates. The rules live in App\Http\Requests\Admin\Finance\TaxRateRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Tax Rate') : __('Add New Tax Rate')"
             :action="$item ? route('admin.taxrate.update', $item->id) : route('admin.taxrate.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.taxrate.index')"
             back-label="Tax Rates"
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

    <x-form-field label="Tax Type" name="tax_type" width="col-12 col-md-4">
        <select id="tax_type" name="tax_type" class="form-select {{ $invalid('tax_type') }}">
            <option value="">@lang('Select Tax Type')</option>
            @foreach (['vat' => 'VAT', 'ait' => 'AIT', 'tds' => 'TDS', 'vds' => 'VDS'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('tax_type', $item?->tax_type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Rate" name="rate" width="col-12 col-md-4" required>
        <input type="number" id="rate" name="rate" class="form-control {{ $invalid('rate') }}"
               value="{{ old('rate', $item?->rate ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Effective From" name="effective_from" width="col-12 col-md-4">
        <input type="date" id="effective_from" name="effective_from" class="form-control {{ $invalid('effective_from') }}"
               value="{{ old('effective_from', optional($item?->effective_from)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Effective To" name="effective_to" width="col-12 col-md-4">
        <input type="date" id="effective_to" name="effective_to" class="form-control {{ $invalid('effective_to') }}"
               value="{{ old('effective_to', optional($item?->effective_to)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Ledger Account" name="ledger_account_id" width="col-12 col-md-4">
        <select id="ledger_account_id" name="ledger_account_id" class="form-select {{ $invalid('ledger_account_id') }}">
            <option value="">@lang('Select Ledger Account')</option>
            @foreach ($ledgerAccountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('ledger_account_id', $item?->ledger_account_id ?? null) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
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
