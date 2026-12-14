{{--
    Add / edit form for Kpi Targets. The rules live in App\Http\Requests\Admin\Dashboard\KpiTargetRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Kpi Target') : __('Add New Kpi Target')"
             :action="$item ? route('admin.kpitarget.update', $item->id) : route('admin.kpitarget.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.kpitarget.index')"
             back-label="Kpi Targets"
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

    <x-form-field label="KPI" name="kpi_code" width="col-12 col-md-4" required>
        <select id="kpi_code" name="kpi_code" class="form-select {{ $invalid('kpi_code') }}" required>
            <option value="">@lang('Select KPI')</option>
            @foreach (['orders_value' => 'Orders confirmed (BDT)', 'orders_count' => 'Orders confirmed (number)', 'shipped_value' => 'Goods shipped (BDT)', 'on_time_pct' => 'Shipments on time (%)', 'qc_pass_pct' => 'Final inspections passed (%)', 'commission_received' => 'Commission received (BDT)', 'export_money' => 'Export money received (BDT)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('kpi_code', $item?->kpi_code ?? request()->query('kpi_code', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Branch (blank: whole company)" name="branch_id" width="col-12 col-md-4">
        <select id="branch_id" name="branch_id" class="form-select {{ $invalid('branch_id') }}">
            <option value="">@lang('Select Branch (blank: whole company)')</option>
            @foreach ($branchOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('branch_id', $item?->branch_id ?? request()->query('branch_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Period" name="period" width="col-12 col-md-4" required>
        <input type="text" id="period" name="period" class="form-control {{ $invalid('period') }}"
               value="{{ old('period', $item?->period ?? request()->query('period', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Target" name="target" width="col-12 col-md-4" required>
        <input type="number" id="target" name="target" class="form-control {{ $invalid('target') }}"
               value="{{ old('target', $item?->target ?? request()->query('target', '0.00')) }}" required step="0.01" min="0" max="999999999999">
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
