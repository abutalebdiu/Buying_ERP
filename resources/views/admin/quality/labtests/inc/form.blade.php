{{--
    Add / edit form for Lab Tests. The rules live in App\Http\Requests\Admin\Quality\LabTestRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Lab Test') : __('Add New Lab Test')"
             :action="$item ? route('admin.labtest.update', $item->id) : route('admin.labtest.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.labtest.index')"
             back-label="Lab Tests"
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

    <x-form-field label="Order" name="order_id" width="col-12 col-md-4">
        <select id="order_id" name="order_id" class="form-select {{ $invalid('order_id') }}">
            <option value="">@lang('Select Order')</option>
            @foreach ($orderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_id', $item?->order_id ?? request()->query('order_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Style" name="style_id" width="col-12 col-md-4" required>
        <select id="style_id" name="style_id" class="form-select {{ $invalid('style_id') }}" required>
            <option value="">@lang('Select Style')</option>
            @foreach ($styleOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('style_id', $item?->style_id ?? request()->query('style_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Lab" name="lab_id" width="col-12 col-md-4" required>
        <select id="lab_id" name="lab_id" class="form-select {{ $invalid('lab_id') }}" required>
            <option value="">@lang('Select Lab')</option>
            @foreach ($labOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('lab_id', $item?->lab_id ?? request()->query('lab_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Test" name="test_type" width="col-12 col-md-4" required>
        <select id="test_type" name="test_type" class="form-select {{ $invalid('test_type') }}" required>
            <option value="">@lang('Select Test')</option>
            @foreach (['composition' => 'Fibre composition', 'color_fastness' => 'Colour fastness', 'shrinkage' => 'Dimensional stability (shrinkage)', 'pilling' => 'Pilling', 'strength' => 'Tensile / seam strength', 'weight' => 'Fabric weight (GSM)', 'ph' => 'pH value', 'azo' => 'Azo dyes / restricted chemicals', 'formaldehyde' => 'Formaldehyde', 'flammability' => 'Flammability', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('test_type', $item?->test_type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Sent On" name="sent_on" width="col-12 col-md-4" required>
        <input type="date" id="sent_on" name="sent_on" class="form-control {{ $invalid('sent_on') }}"
               value="{{ old('sent_on', optional($item?->sent_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Result On" name="result_on" width="col-12 col-md-4">
        <input type="date" id="result_on" name="result_on" class="form-control {{ $invalid('result_on') }}"
               value="{{ old('result_on', optional($item?->result_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Result" name="result" width="col-12 col-md-4" required>
        <select id="result" name="result" class="form-select {{ $invalid('result') }}" required>
            <option value="">@lang('Select Result')</option>
            @foreach (['pending' => 'Waiting for result', 'pass' => 'Pass', 'fail' => 'Fail'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('result', $item?->result ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Report No." name="report_no" width="col-12 col-md-4">
        <input type="text" id="report_no" name="report_no" class="form-control {{ $invalid('report_no') }}"
               value="{{ old('report_no', $item?->report_no ?? null) }}" maxlength="60">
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
