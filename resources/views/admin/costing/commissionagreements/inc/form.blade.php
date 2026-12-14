{{--
    Add / edit form for Commission Agreements. The rules live in App\Http\Requests\Admin\Costing\CommissionAgreementRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Commission Agreement') : __('Add New Commission Agreement')"
             :action="$item ? route('admin.commissionagreement.update', $item->id) : route('admin.commissionagreement.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.commissionagreement.index')"
             back-label="Commission Agreements"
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

    <x-form-field label="Code" name="code" width="col-12 col-md-4" required>
        <input type="text" id="code" name="code" class="form-control {{ $invalid('code') }}"
               value="{{ old('code', $item?->code ?? null) }}" required maxlength="30">
    </x-form-field>


    <x-form-field label="Buyer" name="buyer_id" width="col-12 col-md-4" required>
        <select id="buyer_id" name="buyer_id" class="form-select {{ $invalid('buyer_id') }}" required>
            <option value="">@lang('Select Buyer')</option>
            @foreach ($buyerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_id', $item?->buyer_id ?? request()->query('buyer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Factory" name="factory_id" width="col-12 col-md-4">
        <select id="factory_id" name="factory_id" class="form-select {{ $invalid('factory_id') }}">
            <option value="">@lang('Select Factory')</option>
            @foreach ($factoryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('factory_id', $item?->factory_id ?? request()->query('factory_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Payer" name="payer" width="col-12 col-md-4">
        <select id="payer" name="payer" class="form-select {{ $invalid('payer') }}">
            <option value="">@lang('Select Payer')</option>
            @foreach (['buyer' => 'Buyer pays', 'factory' => 'Factory pays'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('payer', $item?->payer ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Money Path" name="money_path" width="col-12 col-md-4" required>
        <select id="money_path" name="money_path" class="form-select {{ $invalid('money_path') }}" required>
            <option value="">@lang('Select Money Path')</option>
            @foreach (['pass_through' => 'Full payment through buying house', 'commission_only' => 'Commission only (buyer pays factory direct)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('money_path', $item?->money_path ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Commission Basis" name="basis" width="col-12 col-md-4" required>
        <select id="basis" name="basis" class="form-select {{ $invalid('basis') }}" required>
            <option value="">@lang('Select Commission Basis')</option>
            @foreach (['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('basis', $item?->basis ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Commission Rate" name="rate" width="col-12 col-md-4" required>
        <input type="number" id="rate" name="rate" class="form-control {{ $invalid('rate') }}"
               value="{{ old('rate', $item?->rate ?? '0.000000') }}" required step="0.000001" min="0">
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4" required>
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}" required>
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Valid From" name="valid_from" width="col-12 col-md-4" required>
        <input type="date" id="valid_from" name="valid_from" class="form-control {{ $invalid('valid_from') }}"
               value="{{ old('valid_from', optional($item?->valid_from)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Valid To" name="valid_to" width="col-12 col-md-4">
        <input type="date" id="valid_to" name="valid_to" class="form-control {{ $invalid('valid_to') }}"
               value="{{ old('valid_to', optional($item?->valid_to)->format('Y-m-d')) }}">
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
