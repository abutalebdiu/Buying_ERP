{{--
    Add / edit form for Claim Lines. The rules live in App\Http\Requests\Admin\Claim\ClaimLineRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Claim Line') : __('Add New Claim Line')"
             :action="$item ? route('admin.claimline.update', $item->id) : route('admin.claimline.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.claimline.index')"
             back-label="Claim Lines"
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

    <x-form-field label="Claim" name="buyer_claim_id" width="col-12 col-md-4" required>
        <select id="buyer_claim_id" name="buyer_claim_id" class="form-select {{ $invalid('buyer_claim_id') }}" required>
            <option value="">@lang('Select Claim')</option>
            @foreach ($buyerClaimOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_claim_id', $item?->buyer_claim_id ?? request()->query('buyer_claim_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Order Line" name="order_detail_id" width="col-12 col-md-4" required>
        <select id="order_detail_id" name="order_detail_id" class="form-select {{ $invalid('order_detail_id') }}" required>
            <option value="">@lang('Select Order Line')</option>
            @foreach ($orderDetailOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_detail_id', $item?->order_detail_id ?? request()->query('order_detail_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Defect" name="defect_code_id" width="col-12 col-md-4">
        <select id="defect_code_id" name="defect_code_id" class="form-select {{ $invalid('defect_code_id') }}">
            <option value="">@lang('Select Defect')</option>
            @foreach ($defectCodeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('defect_code_id', $item?->defect_code_id ?? request()->query('defect_code_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Pcs" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? request()->query('qty', '0.000')) }}" required step="0.001" min="0">
    </x-form-field>


    <x-form-field label="Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? request()->query('amount', '0.0000')) }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12 col-md-4">
        <input type="text" id="remarks" name="remarks" class="form-control {{ $invalid('remarks') }}"
               value="{{ old('remarks', $item?->remarks ?? request()->query('remarks', null)) }}" maxlength="191">
    </x-form-field>

</x-form-card>
