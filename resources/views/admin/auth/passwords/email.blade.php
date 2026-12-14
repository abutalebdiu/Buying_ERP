@extends('admin.auth.layout', ['title' => 'Account Recovery'])

@section('heading', __('Forgot password?'))
@section('subheading', __('Enter your account email and we will send you a 6 digit code.'))

@section('form')
    <form action="{{ route('admin.password.reset') }}" method="POST" class="verify-gcaptcha" data-auth-form>
        @csrf

        <label class="al-label" for="email">@lang('Email')</label>
        <div class="al-field">
            <i class="bi bi-envelope" aria-hidden="true"></i>
            <input type="email" id="email" name="email" value="{{ old('email', session('pass_res_mail')) }}"
                placeholder="@lang('Enter your email')" autocomplete="email" required autofocus>
        </div>

        <div class="al-captcha">
            <x-captcha :admin="true" />
        </div>

        <button type="submit" class="al-submit">
            <span class="al-spinner" aria-hidden="true"></span>
            <span>@lang('Send Code')</span>
        </button>
    </form>

    <p class="al-foot"><a href="{{ route('admin.login') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> @lang('Back to sign in')</a></p>
@endsection
