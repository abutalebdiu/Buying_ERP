{{--
    Add / edit form for T&A Templates. The rules live in App\Http\Requests\Admin\Merchandising\TaTemplateRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit T&A Template') : __('Add New T&A Template')"
             :action="$item ? route('admin.tatemplate.update', $item->id) : route('admin.tatemplate.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.tatemplate.index')"
             back-label="T&A Templates"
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


    <x-form-field label="Business Model" name="business_model" width="col-12 col-md-4" required>
        <select id="business_model" name="business_model" class="form-select {{ $invalid('business_model') }}" required>
            <option value="">@lang('Select Business Model')</option>
            @foreach (['agency' => 'Buying house commission', 'direct' => 'Direct export', 'both' => 'Both'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('business_model', $item?->business_model ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Lead Time (days)" name="lead_days" width="col-12 col-md-4" required>
        <input type="number" id="lead_days" name="lead_days" class="form-control {{ $invalid('lead_days') }}"
               value="{{ old('lead_days', $item?->lead_days ?? null) }}" required min="1" max="365">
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
