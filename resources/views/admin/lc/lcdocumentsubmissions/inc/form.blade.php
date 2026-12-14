{{--
    Add / edit form for Documents to Bank. The rules live in App\Http\Requests\Admin\Lc\LcDocumentSubmissionRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Documents to Bank') : __('Add New Documents to Bank')"
             :action="$item ? route('admin.lcdocumentsubmission.update', $item->id) : route('admin.lcdocumentsubmission.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.lcdocumentsubmission.index')"
             back-label="Documents to Bank"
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

    <x-form-field label="LC" name="lc_id" width="col-12 col-md-4" required>
        <select id="lc_id" name="lc_id" class="form-select {{ $invalid('lc_id') }}" required>
            <option value="">@lang('Select LC')</option>
            @foreach ($lcOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('lc_id', $item?->lc_id ?? request()->query('lc_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Commercial Invoice" name="commercial_invoice_id" width="col-12 col-md-4" required>
        <select id="commercial_invoice_id" name="commercial_invoice_id" class="form-select {{ $invalid('commercial_invoice_id') }}" required>
            <option value="">@lang('Select Commercial Invoice')</option>
            @foreach ($commercialInvoiceOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('commercial_invoice_id', $item?->commercial_invoice_id ?? request()->query('commercial_invoice_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Negotiating Bank Account" name="account_id" width="col-12 col-md-4">
        <select id="account_id" name="account_id" class="form-select {{ $invalid('account_id') }}">
            <option value="">@lang('Select Negotiating Bank Account')</option>
            @foreach ($accountOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('account_id', $item?->account_id ?? request()->query('account_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Submitted On" name="submitted_on" width="col-12 col-md-4" required>
        <input type="date" id="submitted_on" name="submitted_on" class="form-control {{ $invalid('submitted_on') }}"
               value="{{ old('submitted_on', optional($item?->submitted_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Bank Bill No. (FDBC)" name="bill_no" width="col-12 col-md-4">
        <input type="text" id="bill_no" name="bill_no" class="form-control {{ $invalid('bill_no') }}"
               value="{{ old('bill_no', $item?->bill_no ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Bill Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? '0.0000') }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Accepted On" name="accepted_on" width="col-12 col-md-4">
        <input type="date" id="accepted_on" name="accepted_on" class="form-control {{ $invalid('accepted_on') }}"
               value="{{ old('accepted_on', optional($item?->accepted_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Maturity Date" name="maturity_on" width="col-12 col-md-4">
        <input type="date" id="maturity_on" name="maturity_on" class="form-control {{ $invalid('maturity_on') }}"
               value="{{ old('maturity_on', optional($item?->maturity_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12">
        <textarea id="remarks" name="remarks" rows="3" class="form-control {{ $invalid('remarks') }}">{{ old('remarks', $item?->remarks ?? null) }}</textarea>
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
