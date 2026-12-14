@extends('admin.auth.layout', ['title' => 'Two-Step Sign-In'])

@section('heading', __('Enter your code'))
@section('subheading', __('Open the authenticator app on your phone and type the 6-digit code shown for this account.'))

@section('form')
    <form action="{{ route('admin.mfa.verify') }}" method="POST" data-auth-form>
        @csrf

        <label class="al-label" for="code">@lang('6-digit code')</label>
        <div class="al-field">
            <i class="bi bi-shield-lock" aria-hidden="true"></i>
            <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20"
                placeholder="123456" required autofocus class="@error('code') is-invalid @enderror">
        </div>
        @error('code')
            <p class="text-danger small mb-2">{{ $message }}</p>
        @enderror
        <p class="small text-muted mb-3">@lang('Lost your phone? Type one of your recovery codes instead (like ABCDE-12345). Each one works once.')</p>

        <button type="submit" class="al-submit">
            <span class="al-spinner" aria-hidden="true"></span>
            <span>@lang('Verify and Sign In')</span>
        </button>
        <p class="text-center small mt-3 mb-0"><a href="{{ route('admin.login') }}">@lang('Back to sign in')</a></p>
    </form>
@endsection
