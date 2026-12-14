{{--
    Add / edit form for Seasons. The rules live in App\Http\Requests\Admin\Setting\SeasonRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Season') : __('Add New Season')"
             :action="$item ? route('admin.season.update', $item->id) : route('admin.season.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.season.index')"
             back-label="Seasons"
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
               value="{{ old('code', $item?->code ?? null) }}" required maxlength="30">
    </x-form-field>


    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Year" name="year" width="col-12 col-md-4">
        <input type="number" id="year" name="year" class="form-control {{ $invalid('year') }}"
               value="{{ old('year', $item?->year ?? null) }}" min="0">
    </x-form-field>


    <x-form-field label="Starts On" name="starts_on" width="col-12 col-md-4">
        <input type="date" id="starts_on" name="starts_on" class="form-control {{ $invalid('starts_on') }}"
               value="{{ old('starts_on', optional($item?->starts_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Ends On" name="ends_on" width="col-12 col-md-4">
        <input type="date" id="ends_on" name="ends_on" class="form-control {{ $invalid('ends_on') }}"
               value="{{ old('ends_on', optional($item?->ends_on)->format('Y-m-d')) }}">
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
