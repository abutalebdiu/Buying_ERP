{{--
    Add / edit form for LC Amendments. The rules live in App\Http\Requests\Admin\Lc\LcAmendmentRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit LC Amendment') : __('Add New LC Amendment')"
             :action="$item ? route('admin.lcamendment.update', $item->id) : route('admin.lcamendment.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.lcamendment.index')"
             back-label="LC Amendments"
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

    <x-form-field label="LC" name="lc_id" width="col-12 col-md-4" required>
        <select id="lc_id" name="lc_id" class="form-select {{ $invalid('lc_id') }}" required>
            <option value="">@lang('Select LC')</option>
            @foreach ($lcOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('lc_id', $item?->lc_id ?? request()->query('lc_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Amendment Date" name="amended_on" width="col-12 col-md-4" required>
        <input type="date" id="amended_on" name="amended_on" class="form-control {{ $invalid('amended_on') }}"
               value="{{ old('amended_on', optional($item?->amended_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="New LC Amount" name="new_amount" width="col-12 col-md-4" required>
        <input type="number" id="new_amount" name="new_amount" class="form-control {{ $invalid('new_amount') }}"
               value="{{ old('new_amount', $item?->new_amount ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="New Expiry Date" name="new_expires_on" width="col-12 col-md-4">
        <input type="date" id="new_expires_on" name="new_expires_on" class="form-control {{ $invalid('new_expires_on') }}"
               value="{{ old('new_expires_on', optional($item?->new_expires_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="New Last Shipment Date" name="new_last_ship_on" width="col-12 col-md-4">
        <input type="date" id="new_last_ship_on" name="new_last_ship_on" class="form-control {{ $invalid('new_last_ship_on') }}"
               value="{{ old('new_last_ship_on', optional($item?->new_last_ship_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="What Changed" name="changes" width="col-12" required>
        <textarea id="changes" name="changes" rows="3" class="form-control {{ $invalid('changes') }}" required>{{ old('changes', $item?->changes ?? null) }}</textarea>
    </x-form-field>


    <x-form-field label="Accepted On" name="accepted_on" width="col-12 col-md-4">
        <input type="date" id="accepted_on" name="accepted_on" class="form-control {{ $invalid('accepted_on') }}"
               value="{{ old('accepted_on', optional($item?->accepted_on)->format('Y-m-d')) }}">
    </x-form-field>

</x-form-card>
