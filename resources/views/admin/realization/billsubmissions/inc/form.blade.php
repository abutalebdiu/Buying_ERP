{{--
    Add / edit form for Bills for Collection. The rules live in App\Http\Requests\Admin\Realization\BillSubmissionRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Bill for Collection') : __('Add New Bill for Collection')"
             :action="$item ? route('admin.billsubmission.update', $item->id) : route('admin.billsubmission.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.billsubmission.index')"
             back-label="Bills for Collection"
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

    <x-form-field label="Commercial Invoice" name="commercial_invoice_id" width="col-12 col-md-4" required>
        <select id="commercial_invoice_id" name="commercial_invoice_id" class="form-select {{ $invalid('commercial_invoice_id') }}" required>
            <option value="">@lang('Select Commercial Invoice')</option>
            @foreach ($commercialInvoiceOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('commercial_invoice_id', $item?->commercial_invoice_id ?? request()->query('commercial_invoice_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Collecting Bank Account" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Collecting Bank Account')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Payment Terms" name="payment_mode" width="col-12 col-md-4" required>
        <select id="payment_mode" name="payment_mode" class="form-select {{ $invalid('payment_mode') }}" required>
            <option value="">@lang('Select Payment Terms')</option>
            @foreach (['tt' => 'TT after shipment', 'dp' => 'D/P (documents against payment)', 'da' => 'D/A (documents against acceptance)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('payment_mode', $item?->payment_mode ?? request()->query('payment_mode', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="D/A Tenor (days)" name="tenor_days" width="col-12 col-md-4">
        <input type="number" id="tenor_days" name="tenor_days" class="form-control {{ $invalid('tenor_days') }}"
               value="{{ old('tenor_days', $item?->tenor_days ?? request()->query('tenor_days', null)) }}" min="1" max="360">
    </x-form-field>


    <x-form-field label="Sent to Bank On" name="submitted_on" width="col-12 col-md-4" required>
        <input type="date" id="submitted_on" name="submitted_on" class="form-control {{ $invalid('submitted_on') }}"
               value="{{ old('submitted_on', optional($item?->submitted_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Bill Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? request()->query('amount', '0.0000')) }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Bank Bill No." name="bank_ref" width="col-12 col-md-4">
        <input type="text" id="bank_ref" name="bank_ref" class="form-control {{ $invalid('bank_ref') }}"
               value="{{ old('bank_ref', $item?->bank_ref ?? request()->query('bank_ref', null)) }}" maxlength="191">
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
