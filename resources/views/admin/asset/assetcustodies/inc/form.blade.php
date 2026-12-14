{{--
    Add / edit form for Asset Handovers. The rules live in App\Http\Requests\Admin\Asset\AssetCustodyRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Asset Handover') : __('Add New Asset Handover')"
             :action="$item ? route('admin.assetcustody.update', $item->id) : route('admin.assetcustody.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.assetcustody.index')"
             back-label="Asset Handovers"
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

    <x-form-field label="Asset" name="asset_id" width="col-12 col-md-4" required>
        <select id="asset_id" name="asset_id" class="form-select {{ $invalid('asset_id') }}" required>
            <option value="">@lang('Select Asset')</option>
            @foreach ($assetOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('asset_id', $item?->asset_id ?? request()->query('asset_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Given To" name="employee_id" width="col-12 col-md-4" required>
        <select id="employee_id" name="employee_id" class="form-select {{ $invalid('employee_id') }}" required>
            <option value="">@lang('Select Given To')</option>
            @foreach ($employeeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('employee_id', $item?->employee_id ?? request()->query('employee_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Quantity" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? request()->query('qty', '1')) }}" required min="1" max="100000">
    </x-form-field>


    <x-form-field label="Kept At" name="location" width="col-12 col-md-4">
        <input type="text" id="location" name="location" class="form-control {{ $invalid('location') }}"
               value="{{ old('location', $item?->location ?? request()->query('location', null)) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Purpose" name="purpose" width="col-12 col-md-4">
        <input type="text" id="purpose" name="purpose" class="form-control {{ $invalid('purpose') }}"
               value="{{ old('purpose', $item?->purpose ?? request()->query('purpose', null)) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Given On" name="given_on" width="col-12 col-md-4" required>
        <input type="date" id="given_on" name="given_on" class="form-control {{ $invalid('given_on') }}"
               value="{{ old('given_on', optional($item?->given_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Condition When Given" name="condition_out" width="col-12 col-md-4" required>
        <select id="condition_out" name="condition_out" class="form-select {{ $invalid('condition_out') }}" required>
            <option value="">@lang('Select Condition When Given')</option>
            @foreach (['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('condition_out', $item?->condition_out ?? request()->query('condition_out', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Returned On (blank: still held)" name="returned_on" width="col-12 col-md-4">
        <input type="date" id="returned_on" name="returned_on" class="form-control {{ $invalid('returned_on') }}"
               value="{{ old('returned_on', optional($item?->returned_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Condition on Return" name="condition_in" width="col-12 col-md-4">
        <select id="condition_in" name="condition_in" class="form-select {{ $invalid('condition_in') }}">
            <option value="">@lang('Select Condition on Return')</option>
            @foreach (['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged', 'lost' => 'Lost'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('condition_in', $item?->condition_in ?? request()->query('condition_in', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Return Note" name="return_note" width="col-12 col-md-4">
        <input type="text" id="return_note" name="return_note" class="form-control {{ $invalid('return_note') }}"
               value="{{ old('return_note', $item?->return_note ?? request()->query('return_note', null)) }}" maxlength="191">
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
