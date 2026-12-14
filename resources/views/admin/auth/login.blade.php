@extends('admin.auth.layout', ['title' => 'Admin Login'])

@section('heading', __('Welcome back'))
@section('subheading', __('Sign in to your admin account to continue.'))

@section('form')
    <form action="{{ route('admin.login') }}" method="POST" data-auth-form>
        @csrf

        <label class="al-label" for="username">@lang('Email or Username')</label>
        <div class="al-field">
            <i class="bi bi-person" aria-hidden="true"></i>
            <input type="text" id="username" name="username" value="{{ old('username') }}"
                placeholder="@lang('Enter email or username')" autocomplete="username" autocapitalize="none"
                spellcheck="false" required @if (!old('username')) autofocus @endif>
        </div>

        <div class="al-label-row">
            <label class="al-label" for="password">@lang('Password')</label>
            <a href="{{ route('admin.password.reset') }}">@lang('Forgot password?')</a>
        </div>
        <div class="al-field">
            <i class="bi bi-lock" aria-hidden="true"></i>
            <input type="password" id="password" name="password" placeholder="@lang('Enter password')"
                autocomplete="current-password" required @if (old('username')) autofocus @endif>
            <button type="button" class="al-eye" aria-label="@lang('Show password')" aria-pressed="false" aria-controls="password">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        <p class="al-caps" role="status" hidden><i class="bi bi-capslock" aria-hidden="true"></i> @lang('Caps Lock is on')</p>

        <label class="al-check" for="remember">
            <input type="checkbox" name="remember" id="remember" @checked(old('remember'))>
            <span>@lang('Keep me signed in')</span>
        </label>

        <button type="submit" class="al-submit">
            <span class="al-spinner" aria-hidden="true"></span>
            <span>@lang('Sign In')</span>
        </button>
    </form>
@endsection
