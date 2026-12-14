{{--
    Add / edit form for Office Travel. The rules live in App\Http\Requests\Admin\HR\TravelRequestRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Trip') : __('Add New Trip')"
             :action="$item ? route('admin.travelrequest.update', $item->id) : route('admin.travelrequest.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.travelrequest.index')"
             back-label="Office Travel"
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

    <x-form-field label="Employee" name="employee_id" width="col-12 col-md-4" required>
        <select id="employee_id" name="employee_id" class="form-select {{ $invalid('employee_id') }}" required>
            <option value="">@lang('Select Employee')</option>
            @foreach ($employeeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('employee_id', $item?->employee_id ?? request()->query('employee_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Purpose" name="purpose" width="col-12 col-md-4" required>
        <input type="text" id="purpose" name="purpose" class="form-control {{ $invalid('purpose') }}"
               value="{{ old('purpose', $item?->purpose ?? request()->query('purpose', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Destination" name="destination" width="col-12 col-md-4" required>
        <input type="text" id="destination" name="destination" class="form-control {{ $invalid('destination') }}"
               value="{{ old('destination', $item?->destination ?? request()->query('destination', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Leaving On" name="from_on" width="col-12 col-md-4" required>
        <input type="date" id="from_on" name="from_on" class="form-control {{ $invalid('from_on') }}"
               value="{{ old('from_on', optional($item?->from_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Back On" name="to_on" width="col-12 col-md-4" required>
        <input type="date" id="to_on" name="to_on" class="form-control {{ $invalid('to_on') }}"
               value="{{ old('to_on', optional($item?->to_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Travel By" name="travel_mode" width="col-12 col-md-4" required>
        <select id="travel_mode" name="travel_mode" class="form-select {{ $invalid('travel_mode') }}" required>
            <option value="">@lang('Select Travel By')</option>
            @foreach (['air' => 'Air', 'train' => 'Train', 'bus' => 'Bus', 'launch' => 'Launch / ship', 'car' => 'Hired car', 'office_vehicle' => 'Office vehicle', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('travel_mode', $item?->travel_mode ?? request()->query('travel_mode', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Office Vehicle" name="vehicle_id" width="col-12 col-md-4">
        <select id="vehicle_id" name="vehicle_id" class="form-select {{ $invalid('vehicle_id') }}">
            <option value="">@lang('Select Office Vehicle')</option>
            @foreach ($vehicleOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('vehicle_id', $item?->vehicle_id ?? request()->query('vehicle_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Expected Cost (BDT)" name="estimated_cost" width="col-12 col-md-4" required>
        <input type="number" id="estimated_cost" name="estimated_cost" class="form-control {{ $invalid('estimated_cost') }}"
               value="{{ old('estimated_cost', $item?->estimated_cost ?? request()->query('estimated_cost', '0.00')) }}" required step="0.01" min="0">
    </x-form-field>


    <x-form-field label="Advance (BDT)" name="advance" width="col-12 col-md-4" required>
        <input type="number" id="advance" name="advance" class="form-control {{ $invalid('advance') }}"
               value="{{ old('advance', $item?->advance ?? request()->query('advance', '0.00')) }}" required step="0.01" min="0">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12">
        <textarea id="remarks" name="remarks" rows="3" class="form-control {{ $invalid('remarks') }}">{{ old('remarks', $item?->remarks ?? request()->query('remarks', null)) }}</textarea>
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
