{{--
    Add / edit form for Style Colors. The rules live in App\Http\Requests\Admin\Sample\StyleColorRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Style Color') : __('Add New Style Color')"
             :action="$item ? route('admin.stylecolor.update', $item->id) : route('admin.stylecolor.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.stylecolor.index')"
             back-label="Style Colors"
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


    <x-form-field label="Color" name="color_id" width="col-12 col-md-4" required>
        <select id="color_id" name="color_id" class="form-select {{ $invalid('color_id') }}" required>
            <option value="">@lang('Select Color')</option>
            @foreach ($colorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('color_id', $item?->color_id ?? request()->query('color_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Buyer Color Code" name="buyer_color_code" width="col-12 col-md-4">
        <input type="text" id="buyer_color_code" name="buyer_color_code" class="form-control {{ $invalid('buyer_color_code') }}"
               value="{{ old('buyer_color_code', $item?->buyer_color_code ?? null) }}" maxlength="191">
    </x-form-field>

</x-form-card>
