{{--
    Add / edit form for Document Checklist. The rules live in App\Http\Requests\Admin\Commercial\DocChecklistRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Checklist Item') : __('Add New Checklist Item')"
             :action="$item ? route('admin.docchecklist.update', $item->id) : route('admin.docchecklist.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.docchecklist.index')"
             back-label="Document Checklist"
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

    <x-form-field label="Shipment" name="shipment_id" width="col-12 col-md-4" required>
        <select id="shipment_id" name="shipment_id" class="form-select {{ $invalid('shipment_id') }}" required>
            <option value="">@lang('Select Shipment')</option>
            @foreach ($shipmentOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('shipment_id', $item?->shipment_id ?? request()->query('shipment_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Document" name="doc_type" width="col-12 col-md-4" required>
        <select id="doc_type" name="doc_type" class="form-select {{ $invalid('doc_type') }}" required>
            <option value="">@lang('Select Document')</option>
            @foreach (['commercial_invoice' => 'Commercial invoice', 'packing_list' => 'Packing list', 'bill_of_lading' => 'Bill of lading / AWB', 'certificate_of_origin' => 'Certificate of origin / GSP', 'exp_form' => 'EXP form', 'bill_of_export' => 'Bill of export (customs)', 'bill_of_exchange' => 'Bill of exchange (draft)', 'beneficiary_certificate' => 'Beneficiary certificate', 'inspection_certificate' => 'Inspection certificate', 'insurance' => 'Insurance certificate', 'shipping_advice' => 'Shipping advice', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('doc_type', $item?->doc_type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Required by Bank" name="required" width="col-12 col-md-4" required>
        <select id="required" name="required" class="form-select {{ $invalid('required') }}" required>
            <option value="1" @selected((string) (int) old('required', $item ? (int) $item->required : 0) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('required', $item ? (int) $item->required : 0) === '0')>@lang('No')</option>
        </select>
    </x-form-field>


    <x-form-field label="Ready On" name="ready_on" width="col-12 col-md-4">
        <input type="date" id="ready_on" name="ready_on" class="form-control {{ $invalid('ready_on') }}"
               value="{{ old('ready_on', optional($item?->ready_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12 col-md-4">
        <input type="text" id="remarks" name="remarks" class="form-control {{ $invalid('remarks') }}"
               value="{{ old('remarks', $item?->remarks ?? null) }}" maxlength="191">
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
