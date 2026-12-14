{{--
    Add / edit form for FX Revaluations. The rules live in App\Http\Requests\Admin\Finance\FxRevaluationRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit FX Revaluation') : __('Add New FX Revaluation')"
             :action="$item ? route('admin.fxrevaluation.update', $item->id) : route('admin.fxrevaluation.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.fxrevaluation.index')"
             back-label="FX Revaluations"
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

    <x-form-field label="Revalue On (month end)" name="revalued_on" width="col-12 col-md-4" required>
        <input type="date" id="revalued_on" name="revalued_on" class="form-control {{ $invalid('revalued_on') }}"
               value="{{ old('revalued_on', optional($item?->revalued_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4" required>
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}" required>
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Closing Rate to BDT" name="rate" width="col-12 col-md-4" required>
        <input type="number" id="rate" name="rate" class="form-control {{ $invalid('rate') }}"
               value="{{ old('rate', $item?->rate ?? request()->query('rate', '0.000000')) }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="Ledger" name="ledger_account_id" width="col-12 col-md-4" required>
        <select id="ledger_account_id" name="ledger_account_id" class="form-select {{ $invalid('ledger_account_id') }}" required>
            <option value="">@lang('Select Ledger')</option>
            @foreach ($ledgerAccountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('ledger_account_id', $item?->ledger_account_id ?? request()->query('ledger_account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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
