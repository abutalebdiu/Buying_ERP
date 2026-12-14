{{--
    Add / edit form for Cost Heads. The rules live in App\Http\Requests\Admin\Costing\CostHeadRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Cost Head') : __('Add New Cost Head')"
             :action="$item ? route('admin.costhead.update', $item->id) : route('admin.costhead.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.costhead.index')"
             back-label="Cost Heads"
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


    <x-form-field label="Group" name="group" width="col-12 col-md-4">
        <select id="group" name="group" class="form-select {{ $invalid('group') }}">
            <option value="">@lang('Select Group')</option>
            @foreach (['fabric' => 'Fabric', 'trims' => 'Trims & accessories', 'cm' => 'CM (making)', 'wash' => 'Washing', 'print' => 'Print & embroidery', 'test' => 'Testing', 'freight' => 'Freight', 'commission' => 'Commission', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('group', $item?->group ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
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
