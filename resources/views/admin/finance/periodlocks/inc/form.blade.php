{{--
    Add / edit form for Month Locks. The rules live in App\Http\Requests\Admin\Finance\PeriodLockRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Month Lock') : __('Add New Month Lock')"
             :action="$item ? route('admin.periodlock.update', $item->id) : route('admin.periodlock.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.periodlock.index')"
             back-label="Month Locks"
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


    <x-form-field label="Month" name="month" width="col-12 col-md-4" required>
        <select id="month" name="month" class="form-select {{ $invalid('month') }}" required>
            <option value="">@lang('Select Month')</option>
            @foreach (['1' => 'January', '2' => 'February', '3' => 'March', '4' => 'April', '5' => 'May', '6' => 'June', '7' => 'July', '8' => 'August', '9' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('month', $item?->month ?? request()->query('month', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Why Locked" name="remarks" width="col-12">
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
