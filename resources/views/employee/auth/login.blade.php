@extends('employee.layouts.app')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card mt-5">
                <div class="card-header">
                    <h5 class="card-title mb-0">@lang('Employee Login')</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('employee.login.store') }}" method="POST">
                        @csrf

                        <div class="form-group mb-3">
                            <label class="form-label" for="username">@lang('Employee ID or Mobile')</label>
                            <input id="username" type="text" name="username" class="form-control"
                                   value="{{ old('username') }}" autofocus required>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label" for="password">@lang('Password')</label>
                            <input id="password" type="password" name="password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">@lang('Login')</button>
                    </form>
                </div>
            </div>

            <p class="text-center text-muted mt-3 small">
                @lang('No password yet? Ask an administrator to set one for you.')
            </p>
        </div>
    </div>
@endsection
