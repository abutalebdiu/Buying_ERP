{{--
    Add / edit form for Compliance Audits. The rules live in App\Http\Requests\Admin\Sourcing\ComplianceAuditRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Compliance Audit') : __('Add New Compliance Audit')"
             :action="$item ? route('admin.complianceaudit.update', $item->id) : route('admin.complianceaudit.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.complianceaudit.index')"
             back-label="Compliance Audits"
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

    <x-form-field label="Factory" name="factory_id" width="col-12 col-md-4" required>
        <select id="factory_id" name="factory_id" class="form-select {{ $invalid('factory_id') }}" required>
            <option value="">@lang('Select Factory')</option>
            @foreach ($factoryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('factory_id', $item?->factory_id ?? request()->query('factory_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Audit" name="audit_type" width="col-12 col-md-4" required>
        <select id="audit_type" name="audit_type" class="form-select {{ $invalid('audit_type') }}" required>
            <option value="">@lang('Select Audit')</option>
            @foreach (['bsci' => 'amfori BSCI', 'smeta' => 'Sedex SMETA', 'wrap' => 'WRAP', 'rsc' => 'RSC building safety', 'fire' => 'Fire safety', 'buyer_coc' => 'Buyer code of conduct', 'chemical' => 'Chemical (ZDHC)', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('audit_type', $item?->audit_type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Audit Firm" name="auditor" width="col-12 col-md-4">
        <input type="text" id="auditor" name="auditor" class="form-control {{ $invalid('auditor') }}"
               value="{{ old('auditor', $item?->auditor ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Audited On" name="audited_on" width="col-12 col-md-4" required>
        <input type="date" id="audited_on" name="audited_on" class="form-control {{ $invalid('audited_on') }}"
               value="{{ old('audited_on', optional($item?->audited_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Result" name="result" width="col-12 col-md-4" required>
        <select id="result" name="result" class="form-select {{ $invalid('result') }}" required>
            <option value="">@lang('Select Result')</option>
            @foreach (['pass' => 'Pass', 'conditional' => 'Pass with corrective actions', 'fail' => 'Fail'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('result', $item?->result ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Valid Until" name="valid_until" width="col-12 col-md-4">
        <input type="date" id="valid_until" name="valid_until" class="form-control {{ $invalid('valid_until') }}"
               value="{{ old('valid_until', optional($item?->valid_until)->format('Y-m-d')) }}">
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
