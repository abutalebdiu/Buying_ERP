{{--
    Add / edit form for Buyer Visit Expenses. The rules live in App\Http\Requests\Admin\Crm\BuyerVisitExpenseRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Buyer Visit Expense') : __('Add New Buyer Visit Expense')"
             :action="$item ? route('admin.buyervisitexpense.update', $item->id) : route('admin.buyervisitexpense.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.buyervisitexpense.index')"
             back-label="Buyer Visit Expenses"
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

    <x-form-field label="Buyer Visit" name="buyer_visit_id" width="col-12 col-md-4" required>
        <select id="buyer_visit_id" name="buyer_visit_id" class="form-select {{ $invalid('buyer_visit_id') }}" required>
            <option value="">@lang('Select Buyer Visit')</option>
            @foreach ($buyerVisitOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_visit_id', $item?->buyer_visit_id ?? request()->query('buyer_visit_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Expense Category" name="expense_category_id" width="col-12 col-md-4">
        <select id="expense_category_id" name="expense_category_id" class="form-select {{ $invalid('expense_category_id') }}">
            <option value="">@lang('Select Expense Category')</option>
            @foreach ($expenseCategoryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('expense_category_id', $item?->expense_category_id ?? request()->query('expense_category_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Vendor" name="vendor_id" width="col-12 col-md-4">
        <select id="vendor_id" name="vendor_id" class="form-select {{ $invalid('vendor_id') }}">
            <option value="">@lang('Select Vendor')</option>
            @foreach ($vendorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('vendor_id', $item?->vendor_id ?? request()->query('vendor_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Spent On" name="spent_on" width="col-12 col-md-4" required>
        <input type="date" id="spent_on" name="spent_on" class="form-control {{ $invalid('spent_on') }}"
               value="{{ old('spent_on', optional($item?->spent_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? '0.0000') }}" required step="0.0001" min="0">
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
               value="{{ old('exchange_rate', $item?->exchange_rate ?? '1.000000') }}" required step="0.000001" min="0">
    </x-form-field>

</x-form-card>
