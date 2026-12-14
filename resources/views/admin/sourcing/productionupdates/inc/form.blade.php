{{--
    Add / edit form for Production Updates. The rules live in App\Http\Requests\Admin\Sourcing\ProductionUpdateRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Production Update') : __('Add New Production Update')"
             :action="$item ? route('admin.productionupdate.update', $item->id) : route('admin.productionupdate.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.productionupdate.index')"
             back-label="Production Updates"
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

    <x-form-field label="Order" name="order_id" width="col-12 col-md-4" required>
        <select id="order_id" name="order_id" class="form-select {{ $invalid('order_id') }}" required>
            <option value="">@lang('Select Order')</option>
            @foreach ($orderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_id', $item?->order_id ?? request()->query('order_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Factory" name="factory_id" width="col-12 col-md-4" required>
        <select id="factory_id" name="factory_id" class="form-select {{ $invalid('factory_id') }}" required>
            <option value="">@lang('Select Factory')</option>
            @foreach ($factoryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('factory_id', $item?->factory_id ?? request()->query('factory_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Report Date" name="report_on" width="col-12 col-md-4" required>
        <input type="date" id="report_on" name="report_on" class="form-control {{ $invalid('report_on') }}"
               value="{{ old('report_on', optional($item?->report_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Stage" name="stage" width="col-12 col-md-4" required>
        <select id="stage" name="stage" class="form-select {{ $invalid('stage') }}" required>
            <option value="">@lang('Select Stage')</option>
            @foreach (['cutting' => 'Cutting', 'sewing' => 'Sewing', 'finishing' => 'Finishing', 'packing' => 'Packing'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('stage', $item?->stage ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Colour" name="color_id" width="col-12 col-md-4">
        <select id="color_id" name="color_id" class="form-select {{ $invalid('color_id') }}">
            <option value="">@lang('Select Colour')</option>
            @foreach ($colorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('color_id', $item?->color_id ?? request()->query('color_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Qty (pcs)" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="1">
    </x-form-field>


    <x-form-field label="Defects (pcs)" name="defect_qty" width="col-12 col-md-4" required>
        <input type="number" id="defect_qty" name="defect_qty" class="form-control {{ $invalid('defect_qty') }}"
               value="{{ old('defect_qty', $item?->defect_qty ?? '0.000') }}" required step="0.001" min="0">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12">
        <textarea id="remarks" name="remarks" rows="3" class="form-control {{ $invalid('remarks') }}">{{ old('remarks', $item?->remarks ?? null) }}</textarea>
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
