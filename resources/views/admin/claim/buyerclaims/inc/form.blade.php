{{--
    Add / edit form for Buyer Claims. The rules live in App\Http\Requests\Admin\Claim\BuyerClaimRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Buyer Claim') : __('Add New Buyer Claim')"
             :action="$item ? route('admin.buyerclaim.update', $item->id) : route('admin.buyerclaim.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.buyerclaim.index')"
             back-label="Buyer Claims"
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

    <x-form-field label="Buyer" name="buyer_id" width="col-12 col-md-4" required>
        <select id="buyer_id" name="buyer_id" class="form-select {{ $invalid('buyer_id') }}" required>
            <option value="">@lang('Select Buyer')</option>
            @foreach ($buyerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_id', $item?->buyer_id ?? request()->query('buyer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Order" name="order_id" width="col-12 col-md-4" required>
        <select id="order_id" name="order_id" class="form-select {{ $invalid('order_id') }}" required>
            <option value="">@lang('Select Order')</option>
            @foreach ($orderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_id', $item?->order_id ?? request()->query('order_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Shipment" name="shipment_id" width="col-12 col-md-4">
        <select id="shipment_id" name="shipment_id" class="form-select {{ $invalid('shipment_id') }}">
            <option value="">@lang('Select Shipment')</option>
            @foreach ($shipmentOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('shipment_id', $item?->shipment_id ?? request()->query('shipment_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Claim For" name="claim_type" width="col-12 col-md-4" required>
        <select id="claim_type" name="claim_type" class="form-select {{ $invalid('claim_type') }}" required>
            <option value="">@lang('Select Claim For')</option>
            @foreach (['quality' => 'Quality / defects', 'short_shipment' => 'Short shipment', 'late_delivery' => 'Late delivery', 'discount' => 'Discount / price', 'chargeback' => 'Chargeback', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('claim_type', $item?->claim_type ?? request()->query('claim_type', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Claim Date" name="claimed_on" width="col-12 col-md-4" required>
        <input type="date" id="claimed_on" name="claimed_on" class="form-control {{ $invalid('claimed_on') }}"
               value="{{ old('claimed_on', optional($item?->claimed_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Claimed" name="claimed_amount" width="col-12 col-md-4" required>
        <input type="number" id="claimed_amount" name="claimed_amount" class="form-control {{ $invalid('claimed_amount') }}"
               value="{{ old('claimed_amount', $item?->claimed_amount ?? request()->query('claimed_amount', '0.0000')) }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Agreed" name="agreed_amount" width="col-12 col-md-4">
        <input type="number" id="agreed_amount" name="agreed_amount" class="form-control {{ $invalid('agreed_amount') }}"
               value="{{ old('agreed_amount', $item?->agreed_amount ?? request()->query('agreed_amount', '0.0000')) }}" step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Factory Bears" name="factory_share" width="col-12 col-md-4">
        <input type="number" id="factory_share" name="factory_share" class="form-control {{ $invalid('factory_share') }}"
               value="{{ old('factory_share', $item?->factory_share ?? request()->query('factory_share', '0.0000')) }}" step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="We Bear" name="own_share" width="col-12 col-md-4">
        <input type="number" id="own_share" name="own_share" class="form-control {{ $invalid('own_share') }}"
               value="{{ old('own_share', $item?->own_share ?? request()->query('own_share', '0.0000')) }}" step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Settled By" name="settle_method" width="col-12 col-md-4">
        <select id="settle_method" name="settle_method" class="form-select {{ $invalid('settle_method') }}">
            <option value="">@lang('Select Settled By')</option>
            @foreach (['deduct_payment' => 'Deducted from export payment', 'credit_note' => 'Credit note', 'commission' => 'Deducted from our commission', 'next_order' => 'Adjusted on next order', 'cash' => 'Paid by bank'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('settle_method', $item?->settle_method ?? request()->query('settle_method', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Stage" name="stage" width="col-12 col-md-4" required>
        <select id="stage" name="stage" class="form-select {{ $invalid('stage') }}" required>
            <option value="">@lang('Select Stage')</option>
            @foreach (['open' => 'Open', 'agreed' => 'Agreed', 'settled' => 'Settled', 'rejected' => 'Rejected'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('stage', $item?->stage ?? request()->query('stage', 'open')) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Settled On" name="settled_on" width="col-12 col-md-4">
        <input type="date" id="settled_on" name="settled_on" class="form-control {{ $invalid('settled_on') }}"
               value="{{ old('settled_on', optional($item?->settled_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="What the Buyer Says" name="description" width="col-12" required>
        <textarea id="description" name="description" rows="3" class="form-control {{ $invalid('description') }}" required>{{ old('description', $item?->description ?? request()->query('description', null)) }}</textarea>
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
