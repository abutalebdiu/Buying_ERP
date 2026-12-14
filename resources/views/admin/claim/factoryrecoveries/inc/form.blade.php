{{--
    Add / edit form for Recoveries from Factory. The rules live in App\Http\Requests\Admin\Claim\FactoryRecoveryRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Recovery from Factory') : __('Add New Recovery from Factory')"
             :action="$item ? route('admin.factoryrecovery.update', $item->id) : route('admin.factoryrecovery.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.factoryrecovery.index')"
             back-label="Recoveries from Factory"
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

    <x-form-field label="Claim" name="buyer_claim_id" width="col-12 col-md-4">
        <select id="buyer_claim_id" name="buyer_claim_id" class="form-select {{ $invalid('buyer_claim_id') }}">
            <option value="">@lang('Select Claim')</option>
            @foreach ($buyerClaimOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_claim_id', $item?->buyer_claim_id ?? request()->query('buyer_claim_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Factory" name="factory_id" width="col-12 col-md-4" required>
        <select id="factory_id" name="factory_id" class="form-select {{ $invalid('factory_id') }}" required>
            <option value="">@lang('Select Factory')</option>
            @foreach ($factoryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('factory_id', $item?->factory_id ?? request()->query('factory_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Recovered" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? request()->query('amount', '0.0000')) }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="How" name="method" width="col-12 col-md-4" required>
        <select id="method" name="method" class="form-select {{ $invalid('method') }}" required>
            <option value="">@lang('Select How')</option>
            @foreach (['payable' => 'Deducted from factory payment', 'debit_note' => 'Debit note', 'cash' => 'Paid by the factory'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('method', $item?->method ?? request()->query('method', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Recovered On" name="recovered_on" width="col-12 col-md-4" required>
        <input type="date" id="recovered_on" name="recovered_on" class="form-control {{ $invalid('recovered_on') }}"
               value="{{ old('recovered_on', optional($item?->recovered_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Paid Into (if paid by bank)" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Paid Into (if paid by bank)')</option>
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
