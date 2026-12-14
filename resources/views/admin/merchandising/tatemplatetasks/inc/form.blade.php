{{--
    Add / edit form for T&A Template Tasks. The rules live in App\Http\Requests\Admin\Merchandising\TaTemplateTaskRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit T&A Template Task') : __('Add New T&A Template Task')"
             :action="$item ? route('admin.tatemplatetask.update', $item->id) : route('admin.tatemplatetask.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.tatemplatetask.index')"
             back-label="T&A Template Tasks"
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

    <x-form-field label="T&A Template" name="ta_template_id" width="col-12 col-md-4" required>
        <select id="ta_template_id" name="ta_template_id" class="form-select {{ $invalid('ta_template_id') }}" required>
            <option value="">@lang('Select T&A Template')</option>
            @foreach ($taTemplateOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('ta_template_id', $item?->ta_template_id ?? request()->query('ta_template_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Counted From" name="base" width="col-12 col-md-4" required>
        <select id="base" name="base" class="form-select {{ $invalid('base') }}" required>
            <option value="">@lang('Select Counted From')</option>
            @foreach (['order_date' => 'Order date', 'confirmed_on' => 'Order confirmation', 'ex_factory' => 'First ex-factory date'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('base', $item?->base ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Days (+ after, - before)" name="offset_days" width="col-12 col-md-4" required>
        <input type="number" id="offset_days" name="offset_days" class="form-control {{ $invalid('offset_days') }}"
               value="{{ old('offset_days', $item?->offset_days ?? null) }}" required min="-365" max="365">
    </x-form-field>


    <x-form-field label="Role" name="role_id" width="col-12 col-md-4">
        <select id="role_id" name="role_id" class="form-select {{ $invalid('role_id') }}">
            <option value="">@lang('Select Role')</option>
            @foreach ($roleOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('role_id', $item?->role_id ?? request()->query('role_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Sort" name="sort" width="col-12 col-md-4" required>
        <input type="number" id="sort" name="sort" class="form-control {{ $invalid('sort') }}"
               value="{{ old('sort', $item?->sort ?? null) }}" required min="1" max="999">
    </x-form-field>

</x-form-card>
