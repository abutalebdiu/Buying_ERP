{{--
    Add / edit form for Invoices Paid. The rules live in App\Http\Requests\Admin\Realization\CommissionReceiptAllocationRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Invoice Paid') : __('Add New Invoice Paid')"
             :action="$item ? route('admin.commissionreceiptallocation.update', $item->id) : route('admin.commissionreceiptallocation.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.commissionreceiptallocation.index')"
             back-label="Invoices Paid"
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

    <x-form-field label="Money Received" name="commission_receipt_id" width="col-12 col-md-4" required>
        <select id="commission_receipt_id" name="commission_receipt_id" class="form-select {{ $invalid('commission_receipt_id') }}" required>
            <option value="">@lang('Select Money Received')</option>
            @foreach ($commissionReceiptOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('commission_receipt_id', $item?->commission_receipt_id ?? request()->query('commission_receipt_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Commission Invoice" name="commission_invoice_id" width="col-12 col-md-4" required>
        <select id="commission_invoice_id" name="commission_invoice_id" class="form-select {{ $invalid('commission_invoice_id') }}" required>
            <option value="">@lang('Select Commission Invoice')</option>
            @foreach ($commissionInvoiceOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('commission_invoice_id', $item?->commission_invoice_id ?? request()->query('commission_invoice_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Amount Set Against" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? request()->query('amount', '0.0000')) }}" required step="0.0001" min="0.01">
    </x-form-field>

</x-form-card>
