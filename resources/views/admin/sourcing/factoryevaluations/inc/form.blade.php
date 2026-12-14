{{--
    Add / edit form for Factory Evaluations. The rules live in App\Http\Requests\Admin\Sourcing\FactoryEvaluationRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Factory Evaluation') : __('Add New Factory Evaluation')"
             :action="$item ? route('admin.factoryevaluation.update', $item->id) : route('admin.factoryevaluation.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.factoryevaluation.index')"
             back-label="Factory Evaluations"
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


    <x-form-field label="Evaluated On" name="evaluated_on" width="col-12 col-md-4" required>
        <input type="date" id="evaluated_on" name="evaluated_on" class="form-control {{ $invalid('evaluated_on') }}"
               value="{{ old('evaluated_on', optional($item?->evaluated_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Evaluation Type" name="type" width="col-12 col-md-4" required>
        <select id="type" name="type" class="form-select {{ $invalid('type') }}" required>
            <option value="">@lang('Select Evaluation Type')</option>
            @foreach (['initial' => 'Initial (new factory)', 'periodic' => 'Periodic review', 'capacity' => 'Capacity check', 'technical' => 'Technical audit'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('type', $item?->type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Score (out of 100)" name="score" width="col-12 col-md-4" required>
        <input type="number" id="score" name="score" class="form-control {{ $invalid('score') }}"
               value="{{ old('score', $item?->score ?? '0.0000') }}" required step="0.0001" min="0" max="100">
    </x-form-field>


    <x-form-field label="Grade" name="grade" width="col-12 col-md-4" required>
        <select id="grade" name="grade" class="form-select {{ $invalid('grade') }}" required>
            <option value="">@lang('Select Grade')</option>
            @foreach (['A' => 'A - preferred', 'B' => 'B - approved', 'C' => 'C - approved with conditions', 'D' => 'D - not approved'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('grade', $item?->grade ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Capacity (pcs / month)" name="capacity_pcs_month" width="col-12 col-md-4">
        <input type="number" id="capacity_pcs_month" name="capacity_pcs_month" class="form-control {{ $invalid('capacity_pcs_month') }}"
               value="{{ old('capacity_pcs_month', $item?->capacity_pcs_month ?? null) }}" min="1">
    </x-form-field>


    <x-form-field label="Sewing Lines" name="lines" width="col-12 col-md-4">
        <input type="number" id="lines" name="lines" class="form-control {{ $invalid('lines') }}"
               value="{{ old('lines', $item?->lines ?? null) }}" min="1" max="999">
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
