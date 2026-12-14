{{--
    Add / edit form for Bills of Export. The rules live in App\Http\Requests\Admin\Commercial\ExportDeclarationRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Bill of Export') : __('Add New Bill of Export')"
             :action="$item ? route('admin.exportdeclaration.update', $item->id) : route('admin.exportdeclaration.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.exportdeclaration.index')"
             back-label="Bills of Export"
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


    <x-form-field label="Bill of Export No." name="number" width="col-12 col-md-4" required>
        <input type="text" id="number" name="number" class="form-control {{ $invalid('number') }}"
               value="{{ old('number', $item?->number ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Declared On" name="declared_on" width="col-12 col-md-4" required>
        <input type="date" id="declared_on" name="declared_on" class="form-control {{ $invalid('declared_on') }}"
               value="{{ old('declared_on', optional($item?->declared_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Customs Station" name="customs_station" width="col-12 col-md-4" required>
        <select id="customs_station" name="customs_station" class="form-select {{ $invalid('customs_station') }}" required>
            <option value="">@lang('Select Customs Station')</option>
            @foreach (['ctg_port' => 'Chattogram Custom House', 'dhaka_icd' => 'ICD Kamalapur, Dhaka', 'dhaka_air' => 'Dhaka Custom House (airport)', 'benapole' => 'Benapole Custom House', 'mongla' => 'Mongla Custom House', 'pangaon' => 'Pangaon ICT', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('customs_station', $item?->customs_station ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="C&F Agent" name="cnf_agent_id" width="col-12 col-md-4">
        <select id="cnf_agent_id" name="cnf_agent_id" class="form-select {{ $invalid('cnf_agent_id') }}">
            <option value="">@lang('Select C&F Agent')</option>
            @foreach ($cnfAgentOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('cnf_agent_id', $item?->cnf_agent_id ?? request()->query('cnf_agent_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Assessed Value" name="assessed_value" width="col-12 col-md-4" required>
        <input type="number" id="assessed_value" name="assessed_value" class="form-control {{ $invalid('assessed_value') }}"
               value="{{ old('assessed_value', $item?->assessed_value ?? '0.0000') }}" required step="0.0001" min="0.01">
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
