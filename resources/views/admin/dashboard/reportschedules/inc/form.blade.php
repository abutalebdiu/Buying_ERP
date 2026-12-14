{{--
    Add / edit form for Report Schedules. The rules live in App\Http\Requests\Admin\Dashboard\ReportScheduleRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Report Schedule') : __('Add New Report Schedule')"
             :action="$item ? route('admin.reportschedule.update', $item->id) : route('admin.reportschedule.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.reportschedule.index')"
             back-label="Report Schedules"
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

    <x-form-field label="Schedule Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? request()->query('name', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Report" name="report_code" width="col-12 col-md-4" required>
        <select id="report_code" name="report_code" class="form-select {{ $invalid('report_code') }}" required>
            <option value="">@lang('Select Report')</option>
            @foreach (['management' => 'Management summary', 'shipments' => 'Shipments due and late', 'receivables' => 'Money to receive', 'commercial' => 'LCs, BTB bills and EXP forms', 'merchandising' => 'Late work in merchandising'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('report_code', $item?->report_code ?? request()->query('report_code', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="How Often" name="frequency" width="col-12 col-md-4" required>
        <select id="frequency" name="frequency" class="form-select {{ $invalid('frequency') }}" required>
            <option value="">@lang('Select How Often')</option>
            @foreach (['daily' => 'Every day', 'weekly' => 'Every week', 'monthly' => 'Every month'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('frequency', $item?->frequency ?? request()->query('frequency', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Send At (24-hour, Dhaka time)" name="send_at" width="col-12 col-md-4" required>
        <input type="text" id="send_at" name="send_at" class="form-control {{ $invalid('send_at') }}"
               value="{{ old('send_at', $item?->send_at ?? request()->query('send_at', '08:00')) }}" required maxlength="5"
               pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="08:00" inputmode="numeric">
        <div class="form-text">@lang('Like 08:00 or 17:30. The email goes within 5 minutes of this time.')</div>
    </x-form-field>


    <x-form-field label="Day of the Week (weekly)" name="weekday" width="col-12 col-md-4">
        <select id="weekday" name="weekday" class="form-select {{ $invalid('weekday') }}">
            <option value="">@lang('Select Day of the Week (weekly)')</option>
            @foreach (['1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday', '6' => 'Saturday', '7' => 'Sunday'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('weekday', $item?->weekday ?? request()->query('weekday', null)) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Day of the Month (monthly)" name="month_day" width="col-12 col-md-4">
        <input type="number" id="month_day" name="month_day" class="form-control {{ $invalid('month_day') }}"
               value="{{ old('month_day', $item?->month_day ?? request()->query('month_day', null)) }}" min="1" max="28" step="1">
        <div class="form-text">@lang('1 to 28, so every month has it. Needed only for monthly.')</div>
    </x-form-field>


    <x-form-field label="Send To (emails)" name="recipients" width="col-12" required>
        <textarea id="recipients" name="recipients" rows="3" class="form-control {{ $invalid('recipients') }}" required maxlength="2000" placeholder="name@company.com, other@company.com">{{ old('recipients', $item?->recipients ?? request()->query('recipients', null)) }}</textarea>
        <div class="form-text">@lang('Up to 20 email addresses, separated by commas or new lines.') রিপোর্ট পাঠানোর জন্য ইমেইল ঠিকানা কমা দিয়ে আলাদা করে লিখুন (সর্বোচ্চ ২০টি)। ইমেইল পাঠাতে General Setting-এ মেইল সেটিং ঠিক থাকতে হবে।</div>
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
