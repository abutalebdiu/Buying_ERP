{{--
    Add / edit form for Shipping Instructions. The rules live in App\Http\Requests\Admin\Commercial\ShippingInstructionRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Shipping Instruction') : __('Add New Shipping Instruction')"
             :action="$item ? route('admin.shippinginstruction.update', $item->id) : route('admin.shippinginstruction.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.shippinginstruction.index')"
             back-label="Shipping Instructions"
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


    <x-form-field label="Sent On" name="sent_on" width="col-12 col-md-4" required>
        <input type="date" id="sent_on" name="sent_on" class="form-control {{ $invalid('sent_on') }}"
               value="{{ old('sent_on', optional($item?->sent_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Notify Party" name="notify_party" width="col-12">
        <textarea id="notify_party" name="notify_party" rows="3" class="form-control {{ $invalid('notify_party') }}">{{ old('notify_party', $item?->notify_party ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Consignee" name="consignee" width="col-12" required>
        <textarea id="consignee" name="consignee" rows="3" class="form-control {{ $invalid('consignee') }}" required>{{ old('consignee', $item?->consignee ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Shipping Marks" name="marks" width="col-12">
        <textarea id="marks" name="marks" rows="3" class="form-control {{ $invalid('marks') }}">{{ old('marks', $item?->marks ?? null) }}</textarea>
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
