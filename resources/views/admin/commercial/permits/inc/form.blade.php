{{--
    Add / edit form for Permits. The rules live in App\Http\Requests\Admin\Commercial\PermitRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Permit') : __('Add New Permit')"
             :action="$item ? route('admin.permit.update', $item->id) : route('admin.permit.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.permit.index')"
             back-label="Permits"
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

    <x-form-field label="Permit" name="permit_type" width="col-12 col-md-4" required>
        <select id="permit_type" name="permit_type" class="form-select {{ $invalid('permit_type') }}" required>
            <option value="">@lang('Select Permit')</option>
            @foreach (['ud' => 'UD (Utilization Declaration)', 'up' => 'UP (Utilization Permission)', 'export_permit' => 'Export permit', 'erc' => 'ERC (Export Registration Certificate)', 'irc' => 'IRC (Import Registration Certificate)', 'bond' => 'Bonded warehouse licence', 'epb' => 'EPB / association membership', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('permit_type', $item?->permit_type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Permit No." name="number" width="col-12 col-md-4" required>
        <input type="text" id="number" name="number" class="form-control {{ $invalid('number') }}"
               value="{{ old('number', $item?->number ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="For" name="related_type" width="col-12 col-md-4" required>
        <select id="related_type" name="related_type" class="form-select {{ $invalid('related_type') }}" required>
            <option value="">@lang('Select For')</option>
            @foreach (['shipment' => 'A shipment', 'sales_contract' => 'A sales contract', 'company' => 'The company (licence)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('related_type', $item?->related_type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    @include('admin.commercial.fields.permit-target', ['item' => $item ?? null])

    <x-form-field label="Issued On" name="issued_on" width="col-12 col-md-4" required>
        <input type="date" id="issued_on" name="issued_on" class="form-control {{ $invalid('issued_on') }}"
               value="{{ old('issued_on', optional($item?->issued_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Expires On" name="expires_on" width="col-12 col-md-4">
        <input type="date" id="expires_on" name="expires_on" class="form-control {{ $invalid('expires_on') }}"
               value="{{ old('expires_on', optional($item?->expires_on)->format('Y-m-d')) }}">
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
