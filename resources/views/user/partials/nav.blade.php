{{-- Customer portal navigation. Same icon vocabulary as the admin sidenav. --}}
@php
    $is = fn (string $pattern) => request()->routeIs($pattern) ? 'is-active' : '';
    $portalKind = \App\Support\Portal::kind(auth()->user());
    $oldMoney = ! in_array(strtolower((string) auth()->user()->type), ['buyer', 'factory'], true);
@endphp

<nav class="portal__menu">
    <a class="portal__link {{ $is('user.home') }}" href="{{ route('user.home') }}">
        <i class="bi bi-speedometer2"></i> @lang('Dashboard')
    </a>

    @if ($portalKind === 'buyer')
        <div class="portal__label">@lang('Orders & Shipping')</div>
        <a class="portal__link {{ $is('user.buyer.order*') }}" href="{{ route('user.buyer.orders') }}">
            <i class="bi bi-bag-check"></i> @lang('Buyer Orders')
        </a>
        <a class="portal__link {{ $is('user.buyer.sample*') }}" href="{{ route('user.buyer.samples') }}">
            <i class="bi bi-palette"></i> @lang('Samples')
        </a>
        <a class="portal__link {{ $is('user.buyer.shipment*') }}" href="{{ route('user.buyer.shipments') }}">
            <i class="bi bi-truck"></i> @lang('Shipments')
        </a>
        <a class="portal__link {{ $is('user.buyer.invoices') }}" href="{{ route('user.buyer.invoices') }}">
            <i class="bi bi-file-earmark-text"></i> @lang('Invoices')
        </a>
    @elseif ($portalKind === 'factory')
        <div class="portal__label">@lang('Production')</div>
        <a class="portal__link {{ $is('user.factory.po*') }}" href="{{ route('user.factory.pos') }}">
            <i class="bi bi-clipboard-check"></i> @lang('Purchase Orders')
        </a>
        <a class="portal__link {{ $is('user.factory.inspections') }}" href="{{ route('user.factory.inspections') }}">
            <i class="bi bi-patch-check"></i> @lang('QC Results')
        </a>
    @endif

    @if ($oldMoney)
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
    @endif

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
