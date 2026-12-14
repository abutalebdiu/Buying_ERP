{{--
    Add / edit form for Payment Terms. The rules live in App\Http\Requests\Admin\Setting\PaymentTermRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

<x-form-card :title="$item ? __('Edit Payment Term') : __('Add New Payment Term')"
             :action="$item ? route('admin.paymentterm.update', $item->id) : route('admin.paymentterm.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="route('admin.paymentterm.index')"
             back-label="Payment Terms"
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

    <x-form-field label="Code" name="code" width="col-12 col-md-4" required>
        <input type="text" id="code" name="code" class="form-control {{ $invalid('code') }}"
               value="{{ old('code', $item?->code ?? null) }}" required maxlength="30">
    </x-form-field>


    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Type" name="type" width="col-12 col-md-4">
        <select id="type" name="type" class="form-select {{ $invalid('type') }}">
            <option value="">@lang('Select Type')</option>
            @foreach (['lc_sight' => 'LC at sight', 'lc_usance' => 'LC usance', 'tt_advance' => 'TT in advance', 'tt_after' => 'TT after shipment', 'dp' => 'D/P', 'da' => 'D/A', 'cad' => 'CAD', 'open' => 'Open account'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('type', $item?->type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Days" name="days" width="col-12 col-md-4">
        <input type="number" id="days" name="days" class="form-control {{ $invalid('days') }}"
               value="{{ old('days', $item?->days ?? null) }}" min="0">
    </x-form-field>


    <x-form-field label="Advance %" name="advance_pct" width="col-12 col-md-4" required>
        <input type="number" id="advance_pct" name="advance_pct" class="form-control {{ $invalid('advance_pct') }}"
               value="{{ old('advance_pct', $item?->advance_pct ?? '0.0000') }}" required step="0.0001" min="0">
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
