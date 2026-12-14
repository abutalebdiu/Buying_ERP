{{--
    Add / edit form for CAPAs. The rules live in App\Http\Requests\Admin\Quality\CapaRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit CAPA') : __('Add New CAPA')"
             :action="$item ? route('admin.capa.update', $item->id) : route('admin.capa.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.capa.index')"
             back-label="CAPAs"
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

    <x-form-field label="Inspection" name="inspection_id" width="col-12 col-md-4" required>
        <select id="inspection_id" name="inspection_id" class="form-select {{ $invalid('inspection_id') }}" required>
            <option value="">@lang('Select Inspection')</option>
            @foreach ($inspectionOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('inspection_id', $item?->inspection_id ?? request()->query('inspection_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Root Cause" name="root_cause" width="col-12">
        <textarea id="root_cause" name="root_cause" rows="3" class="form-control {{ $invalid('root_cause') }}">{{ old('root_cause', $item?->root_cause ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Corrective Action" name="action" width="col-12" required>
        <textarea id="action" name="action" rows="3" class="form-control {{ $invalid('action') }}" required>{{ old('action', $item?->action ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Responsible" name="owner_id" width="col-12 col-md-4" required>
        <select id="owner_id" name="owner_id" class="form-select {{ $invalid('owner_id') }}" required>
            <option value="">@lang('Select Responsible')</option>
            @foreach ($ownerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('owner_id', $item?->owner_id ?? request()->query('owner_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Due On" name="due_on" width="col-12 col-md-4" required>
        <input type="date" id="due_on" name="due_on" class="form-control {{ $invalid('due_on') }}"
               value="{{ old('due_on', optional($item?->due_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Closed On" name="closed_on" width="col-12 col-md-4">
        <input type="date" id="closed_on" name="closed_on" class="form-control {{ $invalid('closed_on') }}"
               value="{{ old('closed_on', optional($item?->closed_on)->format('Y-m-d')) }}">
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
