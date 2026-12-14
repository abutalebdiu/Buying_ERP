@extends('employee.layouts.app')

@section('content')
    @include('employee.partials.errors')
    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('My Details')</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ([
                            'Name' => $employee->name, 'Employee ID' => $employee->emp_id, 'Designation' => $employee->designation,
                            'Department' => $employee->department?->name, 'Mobile' => $employee->mobile, 'Email' => $employee->email,
                            'Joining Date' => $employee->joindate, 'Address' => $employee->address,
                            'Emergency Contact' => trim($employee->emergency_contact_name . ' ' . $employee->emergency_contact),
                        ] as $label => $value)
                            <div class="col-sm-6"><small class="text-muted d-block">{{ __($label) }}</small>{{ $value ?: '—' }}</div>
                        @endforeach
                    </div>
                    <small class="text-muted d-block mt-3">@lang('To change these details, ask the admin.')</small>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('Change Password')</h6></div>
                <div class="card-body">
                    <form action="{{ route('employee.profile.password') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-12"><label class="form-label" for="current_password">@lang('Current Password')</label>
                            <input id="current_password" type="password" name="current_password" class="form-control" autocomplete="current-password" required></div>
                        <div class="col-12"><label class="form-label" for="password">@lang('New Password')</label>
                            <input id="password" type="password" name="password" class="form-control" minlength="6" autocomplete="new-password" required></div>
                        <div class="col-12"><label class="form-label" for="password_confirmation">@lang('Confirm New Password')</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" minlength="6" autocomplete="new-password" required></div>
                        <div class="col-12"><button class="btn btn-primary w-100">@lang('Change Password')</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
