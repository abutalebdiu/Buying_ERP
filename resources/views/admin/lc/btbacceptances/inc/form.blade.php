{{--
    Add / edit form for BTB Acceptances. The rules live in App\Http\Requests\Admin\Lc\BtbAcceptanceRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit BTB Acceptance') : __('Add New BTB Acceptance')"
             :action="$item ? route('admin.btbacceptance.update', $item->id) : route('admin.btbacceptance.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.btbacceptance.index')"
             back-label="BTB Acceptances"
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

    <x-form-field label="BTB LC" name="btb_lc_id" width="col-12 col-md-4" required>
        <select id="btb_lc_id" name="btb_lc_id" class="form-select {{ $invalid('btb_lc_id') }}" required>
            <option value="">@lang('Select BTB LC')</option>
            @foreach ($btbLcOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('btb_lc_id', $item?->btb_lc_id ?? request()->query('btb_lc_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Supplier Bill No." name="bill_no" width="col-12 col-md-4" required>
        <input type="text" id="bill_no" name="bill_no" class="form-control {{ $invalid('bill_no') }}"
               value="{{ old('bill_no', $item?->bill_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Documents Received" name="docs_received_on" width="col-12 col-md-4" required>
        <input type="date" id="docs_received_on" name="docs_received_on" class="form-control {{ $invalid('docs_received_on') }}"
               value="{{ old('docs_received_on', optional($item?->docs_received_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Accepted On" name="accepted_on" width="col-12 col-md-4">
        <input type="date" id="accepted_on" name="accepted_on" class="form-control {{ $invalid('accepted_on') }}"
               value="{{ old('accepted_on', optional($item?->accepted_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Bill Amount" name="amount" width="col-12 col-md-4" required>
        <input type="number" id="amount" name="amount" class="form-control {{ $invalid('amount') }}"
               value="{{ old('amount', $item?->amount ?? '0.0000') }}" required step="0.0001" min="0.01">
    </x-form-field>


    <x-form-field label="Maturity Date" name="maturity_on" width="col-12 col-md-4">
        <input type="date" id="maturity_on" name="maturity_on" class="form-control {{ $invalid('maturity_on') }}"
               value="{{ old('maturity_on', optional($item?->maturity_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Paid On" name="paid_on" width="col-12 col-md-4">
        <input type="date" id="paid_on" name="paid_on" class="form-control {{ $invalid('paid_on') }}"
               value="{{ old('paid_on', optional($item?->paid_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12">
        <textarea id="remarks" name="remarks" rows="3" class="form-control {{ $invalid('remarks') }}">{{ old('remarks', $item?->remarks ?? null) }}</textarea>
    </x-form-field>

</x-form-card>
