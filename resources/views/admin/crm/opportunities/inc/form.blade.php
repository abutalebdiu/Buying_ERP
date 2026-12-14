{{--
    Add / edit form for Opportunities. The rules live in App\Http\Requests\Admin\Crm\OpportunityRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Opportunity') : __('Add New Opportunity')"
             :action="$item ? route('admin.opportunity.update', $item->id) : route('admin.opportunity.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.opportunity.index')"
             back-label="Opportunities"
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


    <x-form-field label="Buyer" name="buyer_id" width="col-12 col-md-4">
        <select id="buyer_id" name="buyer_id" class="form-select {{ $invalid('buyer_id') }}">
            <option value="">@lang('Select Buyer')</option>
            @foreach ($buyerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_id', $item?->buyer_id ?? request()->query('buyer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Title" name="title" width="col-12 col-md-4" required>
        <input type="text" id="title" name="title" class="form-control {{ $invalid('title') }}"
               value="{{ old('title', $item?->title ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Stage" name="stage" width="col-12 col-md-4">
        <select id="stage" name="stage" class="form-select {{ $invalid('stage') }}">
            <option value="">@lang('Select Stage')</option>
            @foreach (['lead' => 'Lead', 'qualified' => 'Qualified', 'quotation' => 'Quotation sent', 'negotiation' => 'Negotiation', 'won' => 'Won', 'lost' => 'Lost'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('stage', $item?->stage ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Expected Value" name="expected_value" width="col-12 col-md-4" required>
        <input type="number" id="expected_value" name="expected_value" class="form-control {{ $invalid('expected_value') }}"
               value="{{ old('expected_value', $item?->expected_value ?? '0.0000') }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4" required>
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}" required>
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Exchange Rate" name="exchange_rate" width="col-12 col-md-4" required>
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? '1.000000') }}" required step="0.000001" min="0">
    </x-form-field>


    <x-form-field label="Expected Close" name="expected_close" width="col-12 col-md-4">
        <input type="date" id="expected_close" name="expected_close" class="form-control {{ $invalid('expected_close') }}"
               value="{{ old('expected_close', optional($item?->expected_close)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Owner" name="owner_id" width="col-12 col-md-4">
        <select id="owner_id" name="owner_id" class="form-select {{ $invalid('owner_id') }}">
            <option value="">@lang('Select Owner')</option>
            @foreach ($ownerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('owner_id', $item?->owner_id ?? request()->query('owner_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Source" name="source" width="col-12 col-md-4">
        <select id="source" name="source" class="form-select {{ $invalid('source') }}">
            <option value="">@lang('Select Source')</option>
            @foreach (['existing_buyer' => 'Existing buyer', 'referral' => 'Referral', 'trade_fair' => 'Trade fair', 'email' => 'Email', 'website' => 'Website', 'visit' => 'Visit', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('source', $item?->source ?? null) === (string) $option)>@lang($optionLabel)</option>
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
