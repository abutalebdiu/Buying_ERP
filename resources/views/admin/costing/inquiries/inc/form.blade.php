{{--
    Add / edit form for Inquiries. The rules live in App\Http\Requests\Admin\Costing\InquiryRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Inquiry') : __('Add New Inquiry')"
             :action="$item ? route('admin.inquiry.update', $item->id) : route('admin.inquiry.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.inquiry.index')"
             back-label="Inquiries"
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


    <x-form-field label="Buyer" name="buyer_id" width="col-12 col-md-4" required>
        <select id="buyer_id" name="buyer_id" class="form-select {{ $invalid('buyer_id') }}" required>
            <option value="">@lang('Select Buyer')</option>
            @foreach ($buyerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_id', $item?->buyer_id ?? request()->query('buyer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Received On" name="received_on" width="col-12 col-md-4" required>
        <input type="date" id="received_on" name="received_on" class="form-control {{ $invalid('received_on') }}"
               value="{{ old('received_on', optional($item?->received_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Due On" name="due_on" width="col-12 col-md-4">
        <input type="date" id="due_on" name="due_on" class="form-control {{ $invalid('due_on') }}"
               value="{{ old('due_on', optional($item?->due_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Season" name="season_id" width="col-12 col-md-4">
        <select id="season_id" name="season_id" class="form-select {{ $invalid('season_id') }}">
            <option value="">@lang('Select Season')</option>
            @foreach ($seasonOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('season_id', $item?->season_id ?? request()->query('season_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Merchandiser" name="merchandiser_id" width="col-12 col-md-4">
        <select id="merchandiser_id" name="merchandiser_id" class="form-select {{ $invalid('merchandiser_id') }}">
            <option value="">@lang('Select Merchandiser')</option>
            @foreach ($merchandiserOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('merchandiser_id', $item?->merchandiser_id ?? request()->query('merchandiser_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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
