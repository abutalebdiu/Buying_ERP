@extends('admin.auth.layout', ['title' => 'Reset Password'])

@section('heading', __('Set a new password'))
@section('subheading')
    @lang('For') <strong>{{ showEmailAddress($email) }}</strong>
@endsection

@section('form')
    <form action="{{ route('admin.password.change') }}" method="POST" data-auth-form data-reset-form>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label class="al-label" for="password">@lang('New Password')</label>
        <div class="al-field">
            <i class="bi bi-lock" aria-hidden="true"></i>
            <input type="password" id="password" name="password" placeholder="@lang('At least 8 characters')"
                autocomplete="new-password" minlength="8" required autofocus>
            <button type="button" class="al-eye" aria-label="@lang('Show password')" aria-pressed="false" aria-controls="password">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>

        <div class="al-label-row">
            <label class="al-label" for="password_confirmation">@lang('Confirm Password')</label>
        </div>
        <div class="al-field">
            <i class="bi bi-shield-lock" aria-hidden="true"></i>
            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="@lang('Type it again')"
                autocomplete="new-password" minlength="8" required>
            <button type="button" class="al-eye" aria-label="@lang('Show password')" aria-pressed="false" aria-controls="password_confirmation">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        <p class="al-caps" role="status" hidden><i class="bi bi-capslock" aria-hidden="true"></i> @lang('Caps Lock is on')</p>
        <p class="al-match" role="status" hidden></p>

        <button type="submit" class="al-submit al-submit-spaced">
            <span class="al-spinner" aria-hidden="true"></span>
            <span>@lang('Change Password')</span>
        </button>
    </form>

    <p class="al-foot"><a href="{{ route('admin.login') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> @lang('Back to sign in')</a></p>
@endsection

@push('script')
    <script>
        (function () {
            "use strict";
            var first = document.getElementById('password');
            var second = document.getElementById('password_confirmation');
            var note = document.querySelector('.al-match');
            var check = function () {
                var same = first.value === second.value;
                second.setCustomValidity(second.value && !same ? @json(__('Passwords do not match')) : '');
                note.hidden = !second.value;
                note.classList.toggle('is-ok', same);
                note.textContent = same ? @json(__('Passwords match')) : @json(__('Passwords do not match'));
            };
            first.addEventListener('input', check);
            second.addEventListener('input', check);
        })();
    </script>
@endpush
