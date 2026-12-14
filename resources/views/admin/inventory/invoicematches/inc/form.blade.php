{{--
    Add / edit form for Bill Matches. The rules live in App\Http\Requests\Admin\Inventory\InvoiceMatchRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Bill Match') : __('Add New Bill Match')"
             :action="$item ? route('admin.invoicematch.update', $item->id) : route('admin.invoicematch.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.invoicematch.index')"
             back-label="Bill Matches"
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

    <x-form-field label="Purchase" name="purchase_id" width="col-12 col-md-4" required>
        <select id="purchase_id" name="purchase_id" class="form-select {{ $invalid('purchase_id') }}" required>
            <option value="">@lang('Select Purchase')</option>
            @foreach ($purchaseOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('purchase_id', $item?->purchase_id ?? request()->query('purchase_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="GRN" name="grn_id" width="col-12 col-md-4" required>
        <select id="grn_id" name="grn_id" class="form-select {{ $invalid('grn_id') }}" required>
            <option value="">@lang('Select GRN')</option>
            @foreach ($grnOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('grn_id', $item?->grn_id ?? request()->query('grn_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Supplier Bill No." name="bill_no" width="col-12 col-md-4" required>
        <input type="text" id="bill_no" name="bill_no" class="form-control {{ $invalid('bill_no') }}"
               value="{{ old('bill_no', $item?->bill_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Bill Date" name="bill_on" width="col-12 col-md-4" required>
        <input type="date" id="bill_on" name="bill_on" class="form-control {{ $invalid('bill_on') }}"
               value="{{ old('bill_on', optional($item?->bill_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Bill Amount (BDT)" name="bill_amount" width="col-12 col-md-4" required>
        <input type="number" id="bill_amount" name="bill_amount" class="form-control {{ $invalid('bill_amount') }}"
               value="{{ old('bill_amount', $item?->bill_amount ?? '0.0000') }}" required step="0.0001" min="0.01">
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
