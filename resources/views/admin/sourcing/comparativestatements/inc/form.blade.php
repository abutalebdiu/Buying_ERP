{{--
    Add / edit form for Comparative Statements. The rules live in App\Http\Requests\Admin\Sourcing\ComparativeStatementRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Comparative Statement') : __('Add New Comparative Statement')"
             :action="$item ? route('admin.comparativestatement.update', $item->id) : route('admin.comparativestatement.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.comparativestatement.index')"
             back-label="Comparative Statements"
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

    <x-form-field label="RFQ" name="rfq_id" width="col-12 col-md-4" required>
        <select id="rfq_id" name="rfq_id" class="form-select {{ $invalid('rfq_id') }}" required>
            <option value="">@lang('Select RFQ')</option>
            @foreach ($rfqOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('rfq_id', $item?->rfq_id ?? request()->query('rfq_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    @include('admin.sourcing.fields.rfq-quote', ['item' => $item ?? null])

    <x-form-field label="Why this factory" name="reason" width="col-12" required>
        <textarea id="reason" name="reason" rows="3" class="form-control {{ $invalid('reason') }}" required>{{ old('reason', $item?->reason ?? null) }}</textarea>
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
