{{--
    Add / edit form for Currencies. The rules live in App\Http\Requests\Admin\Setting\CurrencyRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Currency') : __('Add New Currency')"
             :action="$item ? route('admin.currency.update', $item->id) : route('admin.currency.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.currency.index')"
             back-label="Currencies"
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

    <x-form-field label="Code" name="code" width="col-12 col-md-4" required>
        <input type="text" id="code" name="code" class="form-control {{ $invalid('code') }}"
               value="{{ old('code', $item?->code ?? null) }}" required maxlength="3">
    </x-form-field>


    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Symbol" name="symbol" width="col-12 col-md-4">
        <input type="text" id="symbol" name="symbol" class="form-control {{ $invalid('symbol') }}"
               value="{{ old('symbol', $item?->symbol ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Decimals" name="decimals" width="col-12 col-md-4">
        <input type="number" id="decimals" name="decimals" class="form-control {{ $invalid('decimals') }}"
               value="{{ old('decimals', $item?->decimals ?? null) }}" min="0">
    </x-form-field>


    <x-form-field label="Is Base" name="is_base" width="col-12 col-md-4" required>
        <select id="is_base" name="is_base" class="form-select {{ $invalid('is_base') }}" required>
            <option value="1" @selected((string) (int) old('is_base', $item ? (int) $item->is_base : 0) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('is_base', $item ? (int) $item->is_base : 0) === '0')>@lang('No')</option>
        </select>
    </x-form-field>


    <x-form-field label="Sort" name="sort" width="col-12 col-md-4">
        <input type="number" id="sort" name="sort" class="form-control {{ $invalid('sort') }}"
               value="{{ old('sort', $item?->sort ?? null) }}" min="0">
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
