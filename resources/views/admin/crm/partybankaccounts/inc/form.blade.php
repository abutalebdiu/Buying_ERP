{{--
    Add / edit form for Party Bank Accounts. The rules live in App\Http\Requests\Admin\Crm\PartyBankAccountRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Party Bank Account') : __('Add New Party Bank Account')"
             :action="$item ? route('admin.partybankaccount.update', $item->id) : route('admin.partybankaccount.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.partybankaccount.index')"
             back-label="Party Bank Accounts"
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

    <x-form-field label="Party" name="user_id" width="col-12 col-md-4" required>
        <select id="user_id" name="user_id" class="form-select {{ $invalid('user_id') }}" required>
            <option value="">@lang('Select Party')</option>
            @foreach ($userOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('user_id', $item?->user_id ?? request()->query('user_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Bank Name" name="bank_name" width="col-12 col-md-4" required>
        <input type="text" id="bank_name" name="bank_name" class="form-control {{ $invalid('bank_name') }}"
               value="{{ old('bank_name', $item?->bank_name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Branch Name" name="branch_name" width="col-12 col-md-4">
        <input type="text" id="branch_name" name="branch_name" class="form-control {{ $invalid('branch_name') }}"
               value="{{ old('branch_name', $item?->branch_name ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Account Name" name="account_name" width="col-12 col-md-4" required>
        <input type="text" id="account_name" name="account_name" class="form-control {{ $invalid('account_name') }}"
               value="{{ old('account_name', $item?->account_name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Account No." name="account_no" width="col-12 col-md-4" required>
        <input type="text" id="account_no" name="account_no" class="form-control {{ $invalid('account_no') }}"
               value="{{ old('account_no', $item?->account_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="SWIFT" name="swift" width="col-12 col-md-4">
        <input type="text" id="swift" name="swift" class="form-control {{ $invalid('swift') }}"
               value="{{ old('swift', $item?->swift ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4">
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}">
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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
