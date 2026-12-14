{{--
    Add / edit form for Buyer Visits. The rules live in App\Http\Requests\Admin\Crm\BuyerVisitRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Buyer Visit') : __('Add New Buyer Visit')"
             :action="$item ? route('admin.buyervisit.update', $item->id) : route('admin.buyervisit.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.buyervisit.index')"
             back-label="Buyer Visits"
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


    <x-form-field label="Purpose" name="purpose" width="col-12 col-md-4">
        <input type="text" id="purpose" name="purpose" class="form-control {{ $invalid('purpose') }}"
               value="{{ old('purpose', $item?->purpose ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Arrive On" name="arrive_on" width="col-12 col-md-4" required>
        <input type="date" id="arrive_on" name="arrive_on" class="form-control {{ $invalid('arrive_on') }}"
               value="{{ old('arrive_on', optional($item?->arrive_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Leave On" name="leave_on" width="col-12 col-md-4">
        <input type="date" id="leave_on" name="leave_on" class="form-control {{ $invalid('leave_on') }}"
               value="{{ old('leave_on', optional($item?->leave_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Host" name="host_id" width="col-12 col-md-4">
        <select id="host_id" name="host_id" class="form-select {{ $invalid('host_id') }}">
            <option value="">@lang('Select Host')</option>
            @foreach ($hostOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('host_id', $item?->host_id ?? request()->query('host_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Recoverable" name="recoverable" width="col-12 col-md-4" required>
        <select id="recoverable" name="recoverable" class="form-select {{ $invalid('recoverable') }}" required>
            <option value="1" @selected((string) (int) old('recoverable', $item ? (int) $item->recoverable : 0) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('recoverable', $item ? (int) $item->recoverable : 0) === '0')>@lang('No')</option>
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
