{{--
    Add / edit form for Discrepancies. The rules live in App\Http\Requests\Admin\Lc\DiscrepancyRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Discrepancy') : __('Add New Discrepancy')"
             :action="$item ? route('admin.discrepancy.update', $item->id) : route('admin.discrepancy.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.discrepancy.index')"
             back-label="Discrepancies"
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

    <x-form-field label="Documents" name="lc_document_submission_id" width="col-12 col-md-4" required>
        <select id="lc_document_submission_id" name="lc_document_submission_id" class="form-select {{ $invalid('lc_document_submission_id') }}" required>
            <option value="">@lang('Select Documents')</option>
            @foreach ($lcDocumentSubmissionOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('lc_document_submission_id', $item?->lc_document_submission_id ?? request()->query('lc_document_submission_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Discrepancy" name="kind" width="col-12 col-md-4" required>
        <select id="kind" name="kind" class="form-select {{ $invalid('kind') }}" required>
            <option value="">@lang('Select Discrepancy')</option>
            @foreach (['late_shipment' => 'Late shipment', 'late_presentation' => 'Late presentation', 'expired' => 'Presented after the LC expired', 'overdrawn' => 'Amount over the LC', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('kind', $item?->kind ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Details" name="description" width="col-12" required>
        <textarea id="description" name="description" rows="3" class="form-control {{ $invalid('description') }}" required>{{ old('description', $item?->description ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Discrepancy Fee" name="fee" width="col-12 col-md-4" required>
        <input type="number" id="fee" name="fee" class="form-control {{ $invalid('fee') }}"
               value="{{ old('fee', $item?->fee ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Settled On" name="resolved_on" width="col-12 col-md-4">
        <input type="date" id="resolved_on" name="resolved_on" class="form-control {{ $invalid('resolved_on') }}"
               value="{{ old('resolved_on', optional($item?->resolved_on)->format('Y-m-d')) }}">
    </x-form-field>

</x-form-card>
