{{--
    Add / edit form for Bank Statement Lines. The rules live in App\Http\Requests\Admin\Finance\BankStatementLineRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Bank Statement Line') : __('Add New Bank Statement Line')"
             :action="$item ? route('admin.bankstatementline.update', $item->id) : route('admin.bankstatementline.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.bankstatementline.index')"
             back-label="Bank Statement Lines"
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

    <x-form-field label="Reconciliation" name="bank_reconciliation_id" width="col-12 col-md-4" required>
        <select id="bank_reconciliation_id" name="bank_reconciliation_id" class="form-select {{ $invalid('bank_reconciliation_id') }}" required>
            <option value="">@lang('Select Reconciliation')</option>
            @foreach ($bankReconciliationOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('bank_reconciliation_id', $item?->bank_reconciliation_id ?? request()->query('bank_reconciliation_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Date" name="line_on" width="col-12 col-md-4" required>
        <input type="date" id="line_on" name="line_on" class="form-control {{ $invalid('line_on') }}"
               value="{{ old('line_on', optional($item?->line_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Narration" name="description" width="col-12 col-md-4" required>
        <input type="text" id="description" name="description" class="form-control {{ $invalid('description') }}"
               value="{{ old('description', $item?->description ?? request()->query('description', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Money Out" name="debit" width="col-12 col-md-4" required>
        <input type="number" id="debit" name="debit" class="form-control {{ $invalid('debit') }}"
               value="{{ old('debit', $item?->debit ?? request()->query('debit', '0.00')) }}" required step="0.01" min="0">
    </x-form-field>


    <x-form-field label="Money In" name="credit" width="col-12 col-md-4" required>
        <input type="number" id="credit" name="credit" class="form-control {{ $invalid('credit') }}"
               value="{{ old('credit', $item?->credit ?? request()->query('credit', '0.00')) }}" required step="0.01" min="0">
    </x-form-field>

</x-form-card>
