{{--
    Add / edit form for AQL Plans. The rules live in App\Http\Requests\Admin\Quality\AqlPlanRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit AQL Plan') : __('Add New AQL Plan')"
             :action="$item ? route('admin.aqlplan.update', $item->id) : route('admin.aqlplan.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.aqlplan.index')"
             back-label="AQL Plans"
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

    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Inspection Level" name="inspection_level" width="col-12 col-md-4" required>
        <select id="inspection_level" name="inspection_level" class="form-select {{ $invalid('inspection_level') }}" required>
            <option value="">@lang('Select Inspection Level')</option>
            @foreach (['I' => 'General I', 'II' => 'General II', 'III' => 'General III', 'S-1' => 'Special S-1', 'S-2' => 'Special S-2', 'S-3' => 'Special S-3', 'S-4' => 'Special S-4'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('inspection_level', $item?->inspection_level ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Critical AQL" name="aql_critical" width="col-12 col-md-4" required>
        <input type="number" id="aql_critical" name="aql_critical" class="form-control {{ $invalid('aql_critical') }}"
               value="{{ old('aql_critical', $item?->aql_critical ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Major AQL" name="aql_major" width="col-12 col-md-4" required>
        <input type="number" id="aql_major" name="aql_major" class="form-control {{ $invalid('aql_major') }}"
               value="{{ old('aql_major', $item?->aql_major ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Minor AQL" name="aql_minor" width="col-12 col-md-4" required>
        <input type="number" id="aql_minor" name="aql_minor" class="form-control {{ $invalid('aql_minor') }}"
               value="{{ old('aql_minor', $item?->aql_minor ?? '0.0000') }}" required step="0.0001" min="0">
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
