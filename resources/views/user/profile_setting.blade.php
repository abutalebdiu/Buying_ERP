@extends('user.layouts.app', ['title' => 'Profile Setting'])
@section('content')
    <form class="register" action="{{ route('user.profile.setting') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-12 mb-4">
                <div class="d-flex gap-4 flex-wrap">
                    <div class="user-profile-img">
                        <div>
                            <x-image-uploader image="{{ $user->image }}" class="w-100" type="userProfile"
                                :showSizeFileType=false />
                        </div>
                    </div>
                    <div class="profile-information">
                        <p>{{ $user->name }}</p>
                        <p>{{ $user->email }}</p>
                        <p>{{ $user->mobile }}</p>
                        <p>{{ @$user->address->country }}</p>
                    </div>
                </div>
            </div>

            <div class="pb-3 form-group col-sm-6">
                <label class="form-label" for="name">@lang('Your Name')</label>
                <input id="name" type="text" class="form-control " name="name" value="{{ $user->name }}" required>
            </div>

            <div class="pb-3 form-group col-sm-6">
                <label class="form-label" for="address">@lang('Address')</label>
                <input id="address" type="text" class="form-control " name="address" value="{{ @$user->address->address }}">
            </div>
            <div class="pb-3 form-group col-sm-4">
                <label class="form-label" for="state">@lang('State')</label>
                <input id="state" type="text" class="form-control " name="state" value="{{ @$user->address->state }}">
            </div>

            <div class="pb-3 form-group col-sm-4">
                <label class="form-label" for="zip">@lang('Zip Code')</label>
                <input id="zip" type="text" class="form-control " name="zip" value="{{ @$user->address->zip }}">
            </div>

            <div class="pb-3 form-group col-sm-4">
                <label class="form-label" for="city">@lang('City')</label>
                <input id="city" type="text" class="form-control " name="city" value="{{ @$user->address->city }}">
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-base w-100">@lang('Update Profile')</button>
        </div>
    </form>
@endsection

@push('title')
    <h5 class="card-title">@lang('Profile Setting')</h5>
@endpush
