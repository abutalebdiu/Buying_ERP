{{--
    Add / edit form for Communications. The rules live in App\Http\Requests\Admin\Crm\CommunicationRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Communication') : __('Add New Communication')"
             :action="$item ? route('admin.communication.update', $item->id) : route('admin.communication.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.communication.index')"
             back-label="Communications"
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

    <x-form-field label="Party Type" name="related_type" width="col-12 col-md-4" required>
        <select id="related_type" name="related_type" class="form-select {{ $invalid('related_type') }}" required>
            <option value="">@lang('Select Party Type')</option>
            @foreach (['App\\Models\\User' => 'Party'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('related_type', $item?->related_type ?? 'App\\Models\\User') === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Party" name="related_id" width="col-12 col-md-4" required>
        <select id="related_id" name="related_id" class="form-select {{ $invalid('related_id') }}" required>
            <option value="">@lang('Select Party')</option>
            @foreach ($relatedOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('related_id', $item?->related_id ?? request()->query('related_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Type" name="type" width="col-12 col-md-4" required>
        <select id="type" name="type" class="form-select {{ $invalid('type') }}" required>
            <option value="">@lang('Select Type')</option>
            @foreach (['call' => 'Phone call', 'meeting' => 'Meeting', 'email' => 'Email', 'visit' => 'Visit', 'video' => 'Video call', 'message' => 'Message'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('type', $item?->type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Subject" name="subject" width="col-12 col-md-4" required>
        <input type="text" id="subject" name="subject" class="form-control {{ $invalid('subject') }}"
               value="{{ old('subject', $item?->subject ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Body" name="body" width="col-12">
        <textarea id="body" name="body" rows="3" class="form-control {{ $invalid('body') }}">{{ old('body', $item?->body ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Happened At" name="happened_at" width="col-12 col-md-4" required>
        <input type="datetime-local" id="happened_at" name="happened_at" class="form-control {{ $invalid('happened_at') }}"
               value="{{ old('happened_at', optional($item?->happened_at)->format('Y-m-d\TH:i')) }}" required>
    </x-form-field>


    <x-form-field label="Next Action On" name="next_action_on" width="col-12 col-md-4">
        <input type="date" id="next_action_on" name="next_action_on" class="form-control {{ $invalid('next_action_on') }}"
               value="{{ old('next_action_on', optional($item?->next_action_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Owner" name="owner_id" width="col-12 col-md-4">
        <select id="owner_id" name="owner_id" class="form-select {{ $invalid('owner_id') }}">
            <option value="">@lang('Select Owner')</option>
            @foreach ($ownerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('owner_id', $item?->owner_id ?? request()->query('owner_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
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
