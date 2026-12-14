{{--
    Add / edit form for Lab Dips. The rules live in App\Http\Requests\Admin\Sample\LabDipRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Lab Dip') : __('Add New Lab Dip')"
             :action="$item ? route('admin.labdip.update', $item->id) : route('admin.labdip.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.labdip.index')"
             back-label="Lab Dips"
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


    <x-form-field label="Factory" name="factory_id" width="col-12 col-md-4">
        <select id="factory_id" name="factory_id" class="form-select {{ $invalid('factory_id') }}">
            <option value="">@lang('Select Factory')</option>
            @foreach ($factoryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('factory_id', $item?->factory_id ?? request()->query('factory_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Submit No" name="submit_no" width="col-12 col-md-4" required>
        <input type="number" id="submit_no" name="submit_no" class="form-control {{ $invalid('submit_no') }}"
               value="{{ old('submit_no', $item?->submit_no ?? null) }}" required min="1" max="99">
    </x-form-field>


    <x-form-field label="Submitted On" name="submitted_on" width="col-12 col-md-4" required>
        <input type="date" id="submitted_on" name="submitted_on" class="form-control {{ $invalid('submitted_on') }}"
               value="{{ old('submitted_on', optional($item?->submitted_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Result" name="result" width="col-12 col-md-4">
        <select id="result" name="result" class="form-select {{ $invalid('result') }}">
            <option value="">@lang('Select Result')</option>
            @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('result', $item?->result ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Result On" name="result_on" width="col-12 col-md-4">
        <input type="date" id="result_on" name="result_on" class="form-control {{ $invalid('result_on') }}"
               value="{{ old('result_on', optional($item?->result_on)->format('Y-m-d')) }}">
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
