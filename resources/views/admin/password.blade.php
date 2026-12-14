@extends('admin.layouts.app',['title'=> 'Password Setting'])
@section('panel')

    <div class="row mb-none-30">
        <div class="col-lg-3 col-md-3 mb-30">

            <div class="overflow-hidden card">
                <div class="card-body">
                    <div class="p-3 d-flex bg-primary">
                        <div class="avatar avatar--lg">
                            <img src="{{ getImage(getFilePath('adminProfile').'/'. $admin->image,getFileSize('adminProfile'))}}" alt="@lang('Image')">
                        </div>
                        <div class="ps-3">
                            <h4 class="text-white">{{__($admin->name)}}</h4>
                        </div>
                    </div>
                    <ul class="list-group">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            @lang('Name')
                            <span class="fw-bold">{{ __($admin->name) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            @lang('Username')
                            <span  class="fw-bold">{{ __($admin->username) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            @lang('Email')
                            <span  class="fw-bold">{{ $admin->email }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-9 col-md-9 mb-30">
            <div class="card">
                <div class="card-body">
                    <h5 class="pb-2 mb-4 card-title border-bottom">@lang('Change Password')</h5>

                    <form action="{{ route('admin.password.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3 form-group">
                            <label class="form-label" for="old_password">@lang('Password')</label>
                            <input id="old_password" class="form-control" type="password" name="old_password" required>
                        </div>

                        <div class="mb-3 form-group">
                            <label class="form-label" for="password">@lang('New Password')</label>
                            <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password" maxlength="100">
                            <div class="form-text">{{ \App\Support\Security::passwordHint() }}</div>
                        </div>

                        <div class="mb-3 form-group">
                            <label class="form-label" for="password_confirmation">@lang('Confirm Password')</label>
                            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 btn-lg h-45">@lang('Submit')</button>
                    </form>
                </div>
            </div>
        </div>
    </div>


@endsection

@push('breadcrumb-plugins')
    <a href="{{route('admin.profile')}}" class="btn btn-sm btn-outline-primary" ><i class="las la-user"></i>@lang('Profile Setting')</a>
@endpush
