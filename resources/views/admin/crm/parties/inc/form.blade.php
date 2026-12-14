{{--
    Add / edit a party. The rules live in App\Http\Requests\Admin\Crm\PartyRequest.
    Expects: $item (null when adding), $types and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    $address = $item?->address;
    $address = is_string($address) || $address === null ? $address : collect((array) $address)->filter()->implode(', ');
    $bonded = (string) (int) old('is_bonded', $item ? (int) $item->is_bonded : 0);
@endphp

<x-form-card :title="$item ? __('Edit Party') . ': ' . $item->company_name : __('Add New Party')"
             :action="$item ? route('admin.party.update', $item->id) : route('admin.party.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$item ? route('admin.party.show', $item->id) : route('admin.party.index')"
             back-label="Parties"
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

    <div class="col-12"><h6 class="erp-section-title">@lang('Identity')</h6></div>

    <x-form-field label="Party Type" name="type" width="col-12 col-md-4" required>
        <select name="type" class="form-select {{ $invalid('type') }}" required>
            @if (count($types) > 1)<option value="">@lang('Select Party Type')</option>@endif
            @foreach ($types as $key => $label)
                <option value="{{ $key }}" @selected(old('type', $item?->type ?? request('type')) === $key)>@lang($label)</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Code" name="code" width="col-12 col-md-4" required hint="Short unique code, e.g. HM-SE or FAC-001">
        <input type="text" name="code" class="form-control text-uppercase {{ $invalid('code') }}"
               value="{{ old('code', $item?->code) }}" required maxlength="30">
    </x-form-field>

    <x-form-field label="Company Name" name="company_name" width="col-12 col-md-4" required>
        <input type="text" name="company_name" class="form-control {{ $invalid('company_name') }}"
               value="{{ old('company_name', $item?->company_name) }}" required maxlength="191">
    </x-form-field>

    <x-form-field label="Short Name" name="short_company_name" width="col-12 col-md-4">
        <input type="text" name="short_company_name" class="form-control {{ $invalid('short_company_name') }}"
               value="{{ old('short_company_name', $item?->short_company_name) }}" maxlength="100">
    </x-form-field>

    <x-form-field label="Contact Person" name="name" width="col-12 col-md-4" required>
        <input type="text" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name) }}" required maxlength="191">
    </x-form-field>

    <x-form-field label="Mobile" name="mobile" width="col-12 col-md-4" hint="7 to 15 digits, + allowed at the start">
        <input type="text" name="mobile" class="form-control {{ $invalid('mobile') }}"
               value="{{ old('mobile', $item?->mobile) }}" maxlength="20">
    </x-form-field>

    <x-form-field label="Email" name="email" width="col-12 col-md-4">
        <input type="email" name="email" class="form-control {{ $invalid('email') }}"
               value="{{ old('email', $item?->email) }}" maxlength="191">
    </x-form-field>

    <x-form-field label="Country" name="country_id" width="col-12 col-md-4">
        <select name="country_id" class="form-select {{ $invalid('country_id') }}">
            <option value="">@lang('Select Country')</option>
            @foreach ($countryOptions as $id => $label)
                <option value="{{ $id }}" @selected((string) old('country_id', $item?->country_id) === (string) $id)>{{ $label }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Branch" name="branch_id" width="col-12 col-md-4" hint="Our office that handles this party">
        <select name="branch_id" class="form-select {{ $invalid('branch_id') }}">
            <option value="">@lang('Select Branch')</option>
            @foreach ($branchOptions as $id => $label)
                <option value="{{ $id }}" @selected((string) old('branch_id', $item?->branch_id) === (string) $id)>{{ $label }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Address" name="address" width="col-12">
        <textarea name="address" rows="2" maxlength="500" class="form-control {{ $invalid('address') }}">{{ old('address', $address) }}</textarea>
    </x-form-field>

    <div class="col-12"><h6 class="erp-section-title">@lang('Trading terms')</h6></div>

    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4">
        <select name="currency_id" class="form-select {{ $invalid('currency_id') }}">
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $id => $label)
                <option value="{{ $id }}" @selected((string) old('currency_id', $item?->currency_id) === (string) $id)>{{ $label }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Payment Term" name="payment_term_id" width="col-12 col-md-4">
        <select name="payment_term_id" class="form-select {{ $invalid('payment_term_id') }}">
            <option value="">@lang('Select Payment Term')</option>
            @foreach ($paymentTermOptions as $id => $label)
                <option value="{{ $id }}" @selected((string) old('payment_term_id', $item?->payment_term_id) === (string) $id)>{{ $label }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Credit Limit" name="credit_limit" width="col-12 col-md-4">
        <input type="number" name="credit_limit" step="0.01" min="0" class="form-control {{ $invalid('credit_limit') }}"
               value="{{ old('credit_limit', $item?->credit_limit ?? '0.00') }}">
    </x-form-field>

    <x-form-field label="Bonded" name="is_bonded" width="col-12 col-md-4" required hint="Factory with a bond licence (BTB LC allowed)">
        <select name="is_bonded" class="form-select {{ $invalid('is_bonded') }}" required>
            <option value="0" @selected($bonded === '0')>@lang('No')</option>
            <option value="1" @selected($bonded === '1')>@lang('Yes')</option>
        </select>
    </x-form-field>

    <x-form-field label="Bond Licence No." name="bond_licence_no" width="col-12 col-md-4">
        <input type="text" name="bond_licence_no" class="form-control {{ $invalid('bond_licence_no') }}"
               value="{{ old('bond_licence_no', $item?->bond_licence_no) }}" maxlength="191">
    </x-form-field>

    <x-form-field label="Bond Expires On" name="bond_expires_on" width="col-12 col-md-4">
        <input type="date" name="bond_expires_on" class="form-control {{ $invalid('bond_expires_on') }}"
               value="{{ old('bond_expires_on', optional($item?->bond_expires_on ? \Carbon\Carbon::parse($item->bond_expires_on) : null)->format('Y-m-d')) }}">
    </x-form-field>

    @if ($item)
        <x-form-field label="Status" name="status" width="col-12 col-md-4" required>
            <select name="status" class="form-select {{ $invalid('status') }}" required>
                <option value="1" @selected((string) old('status', (int) $item->status) === '1')>@lang('Active')</option>
                <option value="0" @selected((string) old('status', (int) $item->status) === '0')>@lang('Inactive')</option>
            </select>
        </x-form-field>
    @endif
</x-form-card>
