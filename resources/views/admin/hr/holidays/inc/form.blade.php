{{--
    Add / edit form for Holidays. The rules live in App\Http\Requests\Admin\HR\HolidayRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Holiday') : __('Add New Holiday')"
             :action="$item ? route('admin.holiday.update', $item->id) : route('admin.holiday.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.holiday.index')"
             back-label="Holidays"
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

    <x-form-field label="Date" name="holiday_on" width="col-12 col-md-4" required>
        <input type="date" id="holiday_on" name="holiday_on" class="form-control {{ $invalid('holiday_on') }}"
               value="{{ old('holiday_on', optional($item?->holiday_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Holiday" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? request()->query('name', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Type" name="type" width="col-12 col-md-4" required>
        <select id="type" name="type" class="form-select {{ $invalid('type') }}" required>
            <option value="">@lang('Select Type')</option>
            @foreach (['public' => 'Public holiday', 'festival' => 'Festival', 'weekly' => 'Weekly off', 'company' => 'Company holiday'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('type', $item?->type ?? request()->query('type', null)) === (string) $option)>@lang($optionLabel)</option>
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
