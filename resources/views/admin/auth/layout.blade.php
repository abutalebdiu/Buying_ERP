{{-- Shared shell of the signed-out admin pages: sign in, forgot password, code, new password. --}}
@extends('admin.layouts.master')

@push('style-lib')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
@endpush

@push('style')
    <link rel="stylesheet" href="{{ asset('assets/admin/css/login.css') }}?v={{ @filemtime(public_path('assets/admin/css/login.css')) }}">
@endpush

@section('content')
    <main class="al">
        <section class="al-brand" style="--al-photo: url('{{ asset('assets/admin/images/login-bg.jpg') }}')">
            <a class="al-back" href="{{ route('home') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> @lang('Back to website')</a>

            <div class="al-pitch">
                <h2>@lang('Run your whole business from one dashboard')</h2>
                <p>@lang('Sales, stock, people and accounts, kept together and up to date.')</p>
                <ul>
                    <li><i class="bi bi-cart-check" aria-hidden="true"></i> @lang('Sales & Purchase')</li>
                    <li><i class="bi bi-box-seam" aria-hidden="true"></i> @lang('Warehouse & Stock')</li>
                    <li><i class="bi bi-people" aria-hidden="true"></i> @lang('HR & Payroll')</li>
                    <li><i class="bi bi-bar-chart" aria-hidden="true"></i> @lang('Accounts & Reports')</li>
                </ul>
            </div>

            <small>&copy; {{ date('Y') }} {{ __(gs('site_name')) }}</small>
        </section>

        <section class="al-panel">
            <div class="al-box">
                <img class="al-logo" src="{{ siteLogo() }}" alt="{{ __(gs('site_name')) }}">

                <h1>@yield('heading')</h1>
                <p class="al-sub">@yield('subheading')</p>

                @if ($errors->any())
                    <div class="al-alert" role="alert">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span>{{ __($errors->first()) }}</span>
                    </div>
                @endif

                @yield('form')
            </div>
        </section>
    </main>
@endsection

@push('script')
    <script>
        (function () {
            "use strict";

            document.querySelectorAll('.al-eye').forEach(function (eye) {
                var input = document.getElementById(eye.getAttribute('aria-controls'));
                eye.addEventListener('click', function () {
                    var show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    eye.setAttribute('aria-pressed', String(show));
                    eye.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                    input.focus();
                });
            });

            var caps = document.querySelector('.al-caps');
            if (caps) {
                document.querySelectorAll('.al input[type=password]').forEach(function (input) {
                    ['keydown', 'keyup'].forEach(function (type) {
                        input.addEventListener(type, function (e) {
                            if (e.getModifierState) caps.hidden = !e.getModifierState('CapsLock');
                        });
                    });
                    input.addEventListener('blur', function () { caps.hidden = true; });
                });
            }

            // one submit per click; reset when the page comes back from the history cache
            document.querySelectorAll('[data-auth-form]').forEach(function (form) {
                var submit = form.querySelector('.al-submit');
                form.addEventListener('submit', function (e) {
                    if (e.defaultPrevented) return;
                    submit.disabled = true;
                    submit.classList.add('is-busy');
                });
                window.addEventListener('pageshow', function () {
                    submit.disabled = false;
                    submit.classList.remove('is-busy');
                });
            });
        })();
    </script>
@endpush
