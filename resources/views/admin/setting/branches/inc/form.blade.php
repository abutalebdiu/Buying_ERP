{{--
    Add / edit form for Branches. The rules live in App\Http\Requests\Admin\Setting\BranchRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Branch') : __('Add New Branch')"
             :action="$item ? route('admin.branch.update', $item->id) : route('admin.branch.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.branch.index')"
             back-label="Branches"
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


    <x-form-field label="Name (Bangla)" name="name_bn" width="col-12 col-md-4">
        <input type="text" id="name_bn" name="name_bn" class="form-control {{ $invalid('name_bn') }}"
               value="{{ old('name_bn', $item?->name_bn ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Address" name="address" width="col-12">
        <textarea id="address" name="address" rows="3" class="form-control {{ $invalid('address') }}">{{ old('address', $item?->address ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Phone" name="phone" width="col-12 col-md-4">
        <input type="text" id="phone" name="phone" class="form-control {{ $invalid('phone') }}"
               value="{{ old('phone', $item?->phone ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Is Head Office" name="is_head_office" width="col-12 col-md-4" required>
        <select id="is_head_office" name="is_head_office" class="form-select {{ $invalid('is_head_office') }}" required>
            <option value="1" @selected((string) (int) old('is_head_office', $item ? (int) $item->is_head_office : 0) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('is_head_office', $item ? (int) $item->is_head_office : 0) === '0')>@lang('No')</option>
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
