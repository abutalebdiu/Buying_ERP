{{--
    Add / edit form for Samples. The rules live in App\Http\Requests\Admin\Sample\SampleRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Sample') : __('Add New Sample')"
             :action="$item ? route('admin.sample.update', $item->id) : route('admin.sample.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.sample.index')"
             back-label="Samples"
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

    <x-form-field label="Code" name="code" width="col-12 col-md-4" required>
        <input type="text" id="code" name="code" class="form-control {{ $invalid('code') }}"
               value="{{ old('code', $item?->code ?? null) }}" required maxlength="30">
    </x-form-field>


    <x-form-field label="Style" name="style_id" width="col-12 col-md-4" required>
        <select id="style_id" name="style_id" class="form-select {{ $invalid('style_id') }}" required>
            <option value="">@lang('Select Style')</option>
            @foreach ($styleOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('style_id', $item?->style_id ?? request()->query('style_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Sample Type" name="sample_type_id" width="col-12 col-md-4" required>
        <select id="sample_type_id" name="sample_type_id" class="form-select {{ $invalid('sample_type_id') }}" required>
            <option value="">@lang('Select Sample Type')</option>
            @foreach ($sampleTypeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('sample_type_id', $item?->sample_type_id ?? request()->query('sample_type_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Qty" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="1">
    </x-form-field>


    <x-form-field label="Required On" name="required_on" width="col-12 col-md-4" required>
        <input type="date" id="required_on" name="required_on" class="form-control {{ $invalid('required_on') }}"
               value="{{ old('required_on', optional($item?->required_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Sent On" name="sent_on" width="col-12 col-md-4">
        <input type="date" id="sent_on" name="sent_on" class="form-control {{ $invalid('sent_on') }}"
               value="{{ old('sent_on', optional($item?->sent_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Courier" name="courier" width="col-12 col-md-4">
        <input type="text" id="courier" name="courier" class="form-control {{ $invalid('courier') }}"
               value="{{ old('courier', $item?->courier ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Awb No" name="awb_no" width="col-12 col-md-4">
        <input type="text" id="awb_no" name="awb_no" class="form-control {{ $invalid('awb_no') }}"
               value="{{ old('awb_no', $item?->awb_no ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Merchandiser" name="merchandiser_id" width="col-12 col-md-4">
        <select id="merchandiser_id" name="merchandiser_id" class="form-select {{ $invalid('merchandiser_id') }}">
            <option value="">@lang('Select Merchandiser')</option>
            @foreach ($merchandiserOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('merchandiser_id', $item?->merchandiser_id ?? request()->query('merchandiser_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Result" name="result" width="col-12 col-md-4">
        <select id="result" name="result" class="form-select {{ $invalid('result') }}">
            <option value="">@lang('Select Result')</option>
            @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('result', $item?->result ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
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
