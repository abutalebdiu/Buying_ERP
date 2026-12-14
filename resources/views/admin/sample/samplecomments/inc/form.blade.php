{{--
    Add / edit form for Sample Comments. The rules live in App\Http\Requests\Admin\Sample\SampleCommentRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Sample Comment') : __('Add New Sample Comment')"
             :action="$item ? route('admin.samplecomment.update', $item->id) : route('admin.samplecomment.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.samplecomment.index')"
             back-label="Sample Comments"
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

    <x-form-field label="Sample" name="sample_id" width="col-12 col-md-4" required>
        <select id="sample_id" name="sample_id" class="form-select {{ $invalid('sample_id') }}" required>
            <option value="">@lang('Select Sample')</option>
            @foreach ($sampleOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('sample_id', $item?->sample_id ?? request()->query('sample_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Commented On" name="commented_on" width="col-12 col-md-4" required>
        <input type="date" id="commented_on" name="commented_on" class="form-control {{ $invalid('commented_on') }}"
               value="{{ old('commented_on', optional($item?->commented_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Comment" name="comment" width="col-12" required>
        <textarea id="comment" name="comment" rows="3" class="form-control {{ $invalid('comment') }}" required>{{ old('comment', $item?->comment ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Result" name="result" width="col-12 col-md-4" required>
        <select id="result" name="result" class="form-select {{ $invalid('result') }}" required>
            <option value="">@lang('Select Result')</option>
            @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('result', $item?->result ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>

</x-form-card>
