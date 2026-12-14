{{--
    Customer portal layout.

    Until now these screens borrowed web.layouts.master — the marketing site's
    layout, complete with its public header, footer and carousel JS. That is why
    the customer area never looked like an account area.

    This one is built on the same design system as the admin and employee
    portals, so all three now share one visual language and one theme switcher.
--}}
@php
    $customer = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      data-theme="{{ \App\Lib\Theme::mode() }}" style="--brand: {{ \App\Lib\Theme::color() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ siteFavicon() }}">
    <title>{{ __($title ?? $pageTitle ?? 'My Account') }} — {{ gs('site_name') }}</title>

    <link rel="stylesheet" href="{{ asset('assets/global/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/global/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/global/css/line-awesome.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css">
    @include('partials.theme_head')
    @stack('style-lib')
    @stack('style')
    @stack('styles')
</head>

<body class="portal">

    <header class="portal__topbar">
        <div class="container-fluid d-flex align-items-center gap-3">
            <a class="portal__brand" href="{{ route('user.home') }}">
                <img src="{{ siteLogo() }}" alt="{{ gs('site_name') }}">
            </a>

            <button class="btn btn-action d-lg-none" type="button" data-portal-toggle
                    aria-label="{{ __('Menu') }}">
                <i class="bi bi-list"></i>
            </button>

            <div class="ms-auto d-flex align-items-center gap-2">
                @include('partials.theme_switcher')

                <a href="{{ url('/') }}" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex" target="_blank">
                    <i class="bi bi-globe"></i> @lang('Visit Site')
                </a>

                @auth
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none d-sm-inline">{{ auth()->user()->name ?? __('Account') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a href="{{ route('user.profile.setting') }}"><i class="bi bi-person-gear"></i>@lang('Profile')</a></li>
                            <li><a href="{{ route('user.change.password') }}"><i class="bi bi-key"></i>@lang('Change Password')</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><form action="{{ route('user.logout') }}" method="POST" class="m-0">@csrf<button type="submit" class="text-danger border-0 bg-transparent"><i class="bi bi-box-arrow-right"></i>@lang('Logout')</button></form></li>
                        </ul>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <div class="portal__shell container-fluid">
        <aside class="portal__nav" data-portal-nav>
            @include('user.partials.nav')
        </aside>

        <main class="portal__main">
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('assets/global/js/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/global/js/bootstrap.bundle.min.js') }}"></script>
    @include('partials.notify')

    <script>
        // The nav is a permanent column on wide screens and a toggled panel below
        document.addEventListener('click', function (e) {
            if (e.target.closest('[data-portal-toggle]')) {
                document.querySelector('[data-portal-nav]').classList.toggle('is-open');
            }
        });
    </script>

    @stack('script-lib')
    @stack('script')
    @stack('scripts')
</body>

</html>
