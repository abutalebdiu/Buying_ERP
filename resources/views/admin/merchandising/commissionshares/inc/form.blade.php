{{--
    Add / edit form for Commission Shares. The rules live in App\Http\Requests\Admin\Merchandising\CommissionShareRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Commission Share') : __('Add New Commission Share')"
             :action="$item ? route('admin.commissionshare.update', $item->id) : route('admin.commissionshare.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.commissionshare.index')"
             back-label="Commission Shares"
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


    <x-form-field label="Paid To (type)" name="party_type" width="col-12 col-md-4" required>
        <select id="party_type" name="party_type" class="form-select {{ $invalid('party_type') }}" required>
            <option value="">@lang('Select Paid To (type)')</option>
            @foreach (['agent' => 'Agent (party)', 'employee' => 'Employee'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('party_type', $item?->party_type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    @include('admin.merchandising.fields.share-party', ['item' => $item ?? null])

    <x-form-field label="Basis" name="basis" width="col-12 col-md-4" required>
        <select id="basis" name="basis" class="form-select {{ $invalid('basis') }}" required>
            <option value="">@lang('Select Basis')</option>
            @foreach (['percent' => 'Percent of the order commission', 'per_piece' => 'Per piece', 'fixed' => 'Fixed amount'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('basis', $item?->basis ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Rate" name="rate" width="col-12 col-md-4" required>
        <input type="number" id="rate" name="rate" class="form-control {{ $invalid('rate') }}"
               value="{{ old('rate', $item?->rate ?? '0.000000') }}" required step="0.000001" min="0">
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
