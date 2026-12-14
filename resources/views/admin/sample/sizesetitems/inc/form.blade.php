{{--
    Add / edit form for Size Set Items. The rules live in App\Http\Requests\Admin\Sample\SizeSetItemRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Size Set Item') : __('Add New Size Set Item')"
             :action="$item ? route('admin.sizesetitem.update', $item->id) : route('admin.sizesetitem.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.sizesetitem.index')"
             back-label="Size Set Items"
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

    <x-form-field label="Size Set" name="size_set_id" width="col-12 col-md-4" required>
        <select id="size_set_id" name="size_set_id" class="form-select {{ $invalid('size_set_id') }}" required>
            <option value="">@lang('Select Size Set')</option>
            @foreach ($sizeSetOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('size_set_id', $item?->size_set_id ?? request()->query('size_set_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Size" name="size_id" width="col-12 col-md-4" required>
        <select id="size_id" name="size_id" class="form-select {{ $invalid('size_id') }}" required>
            <option value="">@lang('Select Size')</option>
            @foreach ($sizeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('size_id', $item?->size_id ?? request()->query('size_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Sort" name="sort" width="col-12 col-md-4" required>
        <input type="number" id="sort" name="sort" class="form-control {{ $invalid('sort') }}"
               value="{{ old('sort', $item?->sort ?? null) }}" required min="1">
    </x-form-field>

</x-form-card>
