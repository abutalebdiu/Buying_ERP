{{--
    Add / edit form for Trims Approvals. The rules live in App\Http\Requests\Admin\Sample\TrimsApprovalRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Trims Approval') : __('Add New Trims Approval')"
             :action="$item ? route('admin.trimsapproval.update', $item->id) : route('admin.trimsapproval.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.trimsapproval.index')"
             back-label="Trims Approvals"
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


    <x-form-field label="Product" name="product_id" width="col-12 col-md-4" required>
        <select id="product_id" name="product_id" class="form-select {{ $invalid('product_id') }}" required>
            <option value="">@lang('Select Product')</option>
            @foreach ($productOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('product_id', $item?->product_id ?? request()->query('product_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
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
