{{--
    Add / edit form for Inspections. The rules live in App\Http\Requests\Admin\Quality\InspectionRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Inspection') : __('Add New Inspection')"
             :action="$item ? route('admin.inspection.update', $item->id) : route('admin.inspection.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.inspection.index')"
             back-label="Inspections"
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


    <x-form-field label="Delivery" name="order_delivery_id" width="col-12 col-md-4">
        <select id="order_delivery_id" name="order_delivery_id" class="form-select {{ $invalid('order_delivery_id') }}">
            <option value="">@lang('Select Delivery')</option>
            @foreach ($orderDeliveryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_delivery_id', $item?->order_delivery_id ?? request()->query('order_delivery_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Type" name="type" width="col-12 col-md-4" required>
        <select id="type" name="type" class="form-select {{ $invalid('type') }}" required>
            <option value="">@lang('Select Type')</option>
            @foreach (['inline' => 'Inline', 'pre_final' => 'Pre-final', 'final' => 'Final'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('type', $item?->type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Inspected On" name="inspected_on" width="col-12 col-md-4" required>
        <input type="date" id="inspected_on" name="inspected_on" class="form-control {{ $invalid('inspected_on') }}"
               value="{{ old('inspected_on', optional($item?->inspected_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Inspector" name="inspector_id" width="col-12 col-md-4" required>
        <select id="inspector_id" name="inspector_id" class="form-select {{ $invalid('inspector_id') }}" required>
            <option value="">@lang('Select Inspector')</option>
            @foreach ($inspectorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('inspector_id', $item?->inspector_id ?? request()->query('inspector_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Third-party Inspector" name="third_party_id" width="col-12 col-md-4">
        <select id="third_party_id" name="third_party_id" class="form-select {{ $invalid('third_party_id') }}">
            <option value="">@lang('Select Third-party Inspector')</option>
            @foreach ($thirdPartyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('third_party_id', $item?->third_party_id ?? request()->query('third_party_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="AQL Plan" name="aql_plan_id" width="col-12 col-md-4" required>
        <select id="aql_plan_id" name="aql_plan_id" class="form-select {{ $invalid('aql_plan_id') }}" required>
            <option value="">@lang('Select AQL Plan')</option>
            @foreach ($aqlPlanOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('aql_plan_id', $item?->aql_plan_id ?? request()->query('aql_plan_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Lot Qty (pcs)" name="lot_qty" width="col-12 col-md-4" required>
        <input type="number" id="lot_qty" name="lot_qty" class="form-control {{ $invalid('lot_qty') }}"
               value="{{ old('lot_qty', $item?->lot_qty ?? '0.000') }}" required step="0.001" min="1">
    </x-form-field>


    <x-form-field label="Inspector Summary" name="remarks" width="col-12">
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
