{{--
    Add / edit form for Sales Contract Orders. The rules live in App\Http\Requests\Admin\Commercial\SalesContractOrderRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Sales Contract Order') : __('Add New Sales Contract Order')"
             :action="$item ? route('admin.salescontractorder.update', $item->id) : route('admin.salescontractorder.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.salescontractorder.index')"
             back-label="Sales Contract Orders"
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

    <x-form-field label="Sales Contract" name="sales_contract_id" width="col-12 col-md-4" required>
        <select id="sales_contract_id" name="sales_contract_id" class="form-select {{ $invalid('sales_contract_id') }}" required>
            <option value="">@lang('Select Sales Contract')</option>
            @foreach ($salesContractOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('sales_contract_id', $item?->sales_contract_id ?? request()->query('sales_contract_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Value on Contract" name="value" width="col-12 col-md-4" required>
        <input type="number" id="value" name="value" class="form-control {{ $invalid('value') }}"
               value="{{ old('value', $item?->value ?? '0.0000') }}" required step="0.0001" min="0.01">
    </x-form-field>

</x-form-card>
