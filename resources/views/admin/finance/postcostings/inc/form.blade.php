{{--
    Add / edit form for Post Costing. The rules live in App\Http\Requests\Admin\Finance\PostCostingRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Post Costing') : __('Add New Post Costing')"
             :action="$item ? route('admin.postcosting.update', $item->id) : route('admin.postcosting.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.postcosting.index')"
             back-label="Post Costing"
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

    <x-form-field label="Order" name="order_id" width="col-12 col-md-4" required>
        <select id="order_id" name="order_id" class="form-select {{ $invalid('order_id') }}" required>
            <option value="">@lang('Select Order')</option>
            @foreach ($orderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_id', $item?->order_id ?? request()->query('order_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Cost Head" name="cost_head_id" width="col-12 col-md-4" required>
        <select id="cost_head_id" name="cost_head_id" class="form-select {{ $invalid('cost_head_id') }}" required>
            <option value="">@lang('Select Cost Head')</option>
            @foreach ($costHeadOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('cost_head_id', $item?->cost_head_id ?? request()->query('cost_head_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Planned (cost sheet)" name="planned" width="col-12 col-md-4" required>
        <input type="number" id="planned" name="planned" class="form-control {{ $invalid('planned') }}"
               value="{{ old('planned', $item?->planned ?? request()->query('planned', '0.0000')) }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Actual" name="actual" width="col-12 col-md-4" required>
        <input type="number" id="actual" name="actual" class="form-control {{ $invalid('actual') }}"
               value="{{ old('actual', $item?->actual ?? request()->query('actual', '0.0000')) }}" required step="0.0001" min="0">
    </x-form-field>


    <x-form-field label="Currency" name="currency_id" width="col-12 col-md-4" required>
        <select id="currency_id" name="currency_id" class="form-select {{ $invalid('currency_id') }}" required>
            <option value="">@lang('Select Currency')</option>
            @foreach ($currencyOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('currency_id', $item?->currency_id ?? request()->query('currency_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Rate to BDT" name="exchange_rate" width="col-12 col-md-4" required>
        <input type="number" id="exchange_rate" name="exchange_rate" class="form-control {{ $invalid('exchange_rate') }}"
               value="{{ old('exchange_rate', $item?->exchange_rate ?? request()->query('exchange_rate', '1.000000')) }}" required step="0.000001" min="1.0E-6">
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12">
        <textarea id="remarks" name="remarks" rows="3" class="form-control {{ $invalid('remarks') }}">{{ old('remarks', $item?->remarks ?? request()->query('remarks', null)) }}</textarea>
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
