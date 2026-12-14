{{--
    Add / edit form for Orders on LC. The rules live in App\Http\Requests\Admin\Lc\LcOrderRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Order on LC') : __('Add New Order on LC')"
             :action="$item ? route('admin.lcorder.update', $item->id) : route('admin.lcorder.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.lcorder.index')"
             back-label="Orders on LC"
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


    <x-form-field label="Order" name="order_id" width="col-12 col-md-4" required>
        <select id="order_id" name="order_id" class="form-select {{ $invalid('order_id') }}" required>
            <option value="">@lang('Select Order')</option>
            @foreach ($orderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_id', $item?->order_id ?? request()->query('order_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Value on LC" name="value" width="col-12 col-md-4" required>
        <input type="number" id="value" name="value" class="form-control {{ $invalid('value') }}"
               value="{{ old('value', $item?->value ?? '0.0000') }}" required step="0.0001" min="0.01">
    </x-form-field>

</x-form-card>
