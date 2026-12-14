{{-- Customer portal navigation. Same icon vocabulary as the admin sidenav. --}}
@php
    $is = fn (string $pattern) => request()->routeIs($pattern) ? 'is-active' : '';
@endphp

<nav class="portal__menu">
    <a class="portal__link {{ $is('user.home') }}" href="{{ route('user.home') }}">
        <i class="bi bi-speedometer2"></i> @lang('Dashboard')
    </a>

    <div class="portal__label">@lang('My Account')</div>

    <a class="portal__link {{ $is('user.orders') }}{{ $is('user.order.show') }}" href="{{ route('user.orders') }}">
        <i class="bi bi-receipt"></i> @lang('My Orders')
    </a>
    <a class="portal__link {{ $is('user.payments') }}" href="{{ route('user.payments') }}">
        <i class="bi bi-cash-coin"></i> @lang('My Payments')
    </a>
    <a class="portal__link {{ $is('user.statement') }}" href="{{ route('user.statement') }}">
        <i class="bi bi-journal-text"></i> @lang('Statement')
    </a>

    <div class="portal__label">@lang('Support')</div>

    <a class="portal__link {{ $is('support.index') }}" href="{{ route('support.index') }}">
        <i class="bi bi-chat-right-dots"></i> @lang('My Tickets')
    </a>
    <a class="portal__link {{ $is('support.open') }}" href="{{ route('support.open') }}">
        <i class="bi bi-plus-circle"></i> @lang('New Ticket')
    </a>

    <div class="portal__label">@lang('Account')</div>

    <a class="portal__link {{ $is('user.profile.setting') }}" href="{{ route('user.profile.setting') }}">
        <i class="bi bi-person-gear"></i> @lang('Profile Setting')
    </a>
    <a class="portal__link {{ $is('user.change.password') }}" href="{{ route('user.change.password') }}">
        <i class="bi bi-key"></i> @lang('Change Password')
    </a>
    <form action="{{ route('user.logout') }}" method="POST" class="m-0">
        @csrf
        <button type="submit" class="portal__link text-danger border-0 bg-transparent w-100 text-start">
            <i class="bi bi-box-arrow-right"></i> @lang('Logout')
        </button>
    </form>
</nav>
