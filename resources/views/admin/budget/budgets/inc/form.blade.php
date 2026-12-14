{{--
    Add / edit form for Budgets. The rules live in App\Http\Requests\Admin\Budget\BudgetRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Budget') : __('Add New Budget')"
             :action="$item ? route('admin.budget.update', $item->id) : route('admin.budget.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.budget.index')"
             back-label="Budgets"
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

    <x-form-field label="Financial Year" name="financial_year_id" width="col-12 col-md-4" required>
        <select id="financial_year_id" name="financial_year_id" class="form-select {{ $invalid('financial_year_id') }}" required>
            <option value="">@lang('Select Financial Year')</option>
            @foreach ($financialYearOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('financial_year_id', $item?->financial_year_id ?? request()->query('financial_year_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Cost Center / Department (blank: all)" name="cost_center_id" width="col-12 col-md-4">
        <select id="cost_center_id" name="cost_center_id" class="form-select {{ $invalid('cost_center_id') }}">
            <option value="">@lang('Select Cost Center / Department (blank: all)')</option>
            @foreach ($costCenterOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('cost_center_id', $item?->cost_center_id ?? request()->query('cost_center_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Budget Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? request()->query('name', null)) }}" required maxlength="191">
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
