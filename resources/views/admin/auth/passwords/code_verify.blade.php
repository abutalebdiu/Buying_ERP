@extends('admin.auth.layout', ['title' => 'Code Verify'])

@section('heading', __('Check your email'))
@section('subheading')
    @lang('Enter the 6 digit code sent to') <strong>{{ showEmailAddress($email) }}</strong>
@endsection

@section('form')
    <form action="{{ route('admin.password.verify.code') }}" method="POST" data-auth-form data-code-form>
        @csrf

        <label class="al-label" for="code">@lang('Verification Code')</label>
        <input class="al-code" type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code"
            pattern="[0-9]{6}" maxlength="6" placeholder="••••••" required autofocus>
        <p class="al-hint">@lang('The code works for') {{ \App\Lib\AdminPasswordCode::MINUTES }} @lang('minutes. Check the spam folder too.')</p>

        <button type="submit" class="al-submit">
            <span class="al-spinner" aria-hidden="true"></span>
            <span>@lang('Verify Code')</span>
        </button>
    </form>

    @if ($webmail)
        <a class="al-secondary" href="{{ $webmail }}" target="_blank" rel="noopener">
            <i class="bi bi-envelope-open" aria-hidden="true"></i> @lang('Open Webmail')
        </a>
    @endif

    <p class="al-foot">
        <a href="{{ route('admin.password.reset') }}">@lang('Send a new code')</a>
        <span aria-hidden="true">·</span>
        <a href="{{ route('admin.login') }}">@lang('Back to sign in')</a>
    </p>
@endsection

@push('script')
    <script>
        (function () {
            "use strict";
            var form = document.querySelector('[data-code-form]');
            var input = document.getElementById('code');
            var sent = false;
            // pasted codes often carry spaces
            input.addEventListener('paste', function (e) {
                e.preventDefault();
                input.value = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
                input.dispatchEvent(new Event('input'));
            });
            input.addEventListener('input', function () {
                input.value = input.value.replace(/\D/g, '');
                if (input.value.length === 6 && !sent) {
                    sent = true;
                    form.requestSubmit();
                }
            });
        })();
    </script>
@endpush
