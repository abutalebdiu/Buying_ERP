{{--
    Add / edit form for Asset Repairs and Services. The rules live in App\Http\Requests\Admin\Asset\AssetMaintenanceRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Asset Repair or Service') : __('Add New Asset Repair or Service')"
             :action="$item ? route('admin.assetmaintenance.update', $item->id) : route('admin.assetmaintenance.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.assetmaintenance.index')"
             back-label="Asset Repairs and Services"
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

    <x-form-field label="Asset" name="asset_id" width="col-12 col-md-4" required>
        <select id="asset_id" name="asset_id" class="form-select {{ $invalid('asset_id') }}" required>
            <option value="">@lang('Select Asset')</option>
            @foreach ($assetOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('asset_id', $item?->asset_id ?? request()->query('asset_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Type" name="type" width="col-12 col-md-4" required>
        <select id="type" name="type" class="form-select {{ $invalid('type') }}" required>
            <option value="">@lang('Select Type')</option>
            @foreach (['repair' => 'Repair', 'service' => 'Routine service', 'amc' => 'Maintenance contract (AMC)', 'inspection' => 'Inspection / check', 'parts' => 'Parts replaced'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('type', $item?->type ?? request()->query('type', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Service Provider" name="vendor_id" width="col-12 col-md-4">
        <select id="vendor_id" name="vendor_id" class="form-select {{ $invalid('vendor_id') }}">
            <option value="">@lang('Select Service Provider')</option>
            @foreach ($vendorOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('vendor_id', $item?->vendor_id ?? request()->query('vendor_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Work Done" name="work_done" width="col-12 col-md-4" required>
        <input type="text" id="work_done" name="work_done" class="form-control {{ $invalid('work_done') }}"
               value="{{ old('work_done', $item?->work_done ?? request()->query('work_done', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Serviced On" name="serviced_on" width="col-12 col-md-4" required>
        <input type="date" id="serviced_on" name="serviced_on" class="form-control {{ $invalid('serviced_on') }}"
               value="{{ old('serviced_on', optional($item?->serviced_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Cost (BDT)" name="cost" width="col-12 col-md-4" required>
        <input type="number" id="cost" name="cost" class="form-control {{ $invalid('cost') }}"
               value="{{ old('cost', $item?->cost ?? request()->query('cost', '0.00')) }}" required step="0.01" min="0">
    </x-form-field>


    <x-form-field label="Bill No." name="invoice_no" width="col-12 col-md-4">
        <input type="text" id="invoice_no" name="invoice_no" class="form-control {{ $invalid('invoice_no') }}"
               value="{{ old('invoice_no', $item?->invoice_no ?? request()->query('invoice_no', null)) }}" maxlength="60">
    </x-form-field>


    <x-form-field label="Next Service Due" name="next_due_on" width="col-12 col-md-4">
        <input type="date" id="next_due_on" name="next_due_on" class="form-control {{ $invalid('next_due_on') }}"
               value="{{ old('next_due_on', optional($item?->next_due_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Paid by Expense (optional)" name="expense_id" width="col-12 col-md-4">
        <select id="expense_id" name="expense_id" class="form-select {{ $invalid('expense_id') }}">
            <option value="">@lang('Select Paid by Expense (optional)')</option>
            @foreach ($expenseOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('expense_id', $item?->expense_id ?? request()->query('expense_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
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
