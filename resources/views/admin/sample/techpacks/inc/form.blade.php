{{--
    Add / edit form for Tech Packs. The rules live in App\Http\Requests\Admin\Sample\TechPackRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Tech Pack') : __('Add New Tech Pack')"
             :action="$item ? route('admin.techpack.update', $item->id) : route('admin.techpack.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.techpack.index')"
             back-label="Tech Packs"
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

    <x-form-field label="Style" name="style_id" width="col-12 col-md-4" required>
        <select id="style_id" name="style_id" class="form-select {{ $invalid('style_id') }}" required>
            <option value="">@lang('Select Style')</option>
            @foreach ($styleOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('style_id', $item?->style_id ?? request()->query('style_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Version" name="version" width="col-12 col-md-4" required>
        <input type="number" id="version" name="version" class="form-control {{ $invalid('version') }}"
               value="{{ old('version', $item?->version ?? null) }}" required min="1">
    </x-form-field>


    <x-form-field label="Received On" name="received_on" width="col-12 col-md-4" required>
        <input type="date" id="received_on" name="received_on" class="form-control {{ $invalid('received_on') }}"
               value="{{ old('received_on', optional($item?->received_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Note" name="note" width="col-12">
        <textarea id="note" name="note" rows="3" class="form-control {{ $invalid('note') }}">{{ old('note', $item?->note ?? null) }}</textarea>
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
