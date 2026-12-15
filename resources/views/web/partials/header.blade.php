@php
    $site = \App\Lib\Site::settings();
    $logo = \App\Lib\Site::logo();
    $name = \App\Lib\Site::name();
    $nav = [
        ['home', __('Home'), ['home']],
        ['products', __('Products'), ['products', 'products.show']],
        ['sourcing', __('Sourcing'), ['sourcing']],
        ['quality', __('Quality'), ['quality']],
        ['how.to.order', __('How to Order'), ['how.to.order']],
        ['aboutus', __('About'), ['aboutus']],
        ['contact', __('Contact'), ['contact']],
    ];
    $bn = \App\Lib\Site::isBn();
    $hasBn = \App\Models\Setting\Language::where('code', 'bn')->exists();
@endphp
<div class="xs-topbar">
    <div class="container xs-topbar-in">
        <div class="xs-topbar-contact">
            @if(@$site->email)
                <a href="mailto:{{ $site->email }}"><i class="bi bi-envelope"></i> {{ $site->email }}</a>
            @endif
            @if(@$site->phone)
                <a href="{{ \App\Lib\Site::phoneHref($site->phone) }}"><i class="bi bi-telephone"></i> {{ $site->phone }}</a>
            @endif
            @if($hours = \App\Lib\Site::t($site, 'business_hours'))
                <span class="d-none d-lg-inline"><i class="bi bi-clock"></i> {{ $hours }}</span>
            @endif
        </div>
        @if($hasBn)
            <div class="xs-lang" aria-label="{{ __('Language') }}">
                <a href="{{ route('lang', 'en') }}" class="{{ $bn ? '' : 'active' }}" hreflang="en" lang="en">EN</a>
                <a href="{{ route('lang', 'bn') }}" class="{{ $bn ? 'active' : '' }}" hreflang="bn" lang="bn">বাংলা</a>
            </div>
        @endif
    </div>
</div>
<header class="xs-header" data-header>
    <div class="container xs-header-in">
        <a class="xs-brand" href="{{ route('home') }}" aria-label="{{ $name }}">
            @if($logo)
                <img src="{{ $logo }}" alt="{{ $name }}">
            @else
                <span class="xs-brand-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr(preg_replace('/[^\pL]/u', '', $name), 0, 1)) ?: 'B' }}</span>
                <span class="xs-brand-name">{{ $name }}</span>
            @endif
        </a>
        <button class="xs-burger" type="button" aria-expanded="false" aria-controls="xs-nav" data-nav-toggle>
            <i class="bi bi-list"></i><span class="visually-hidden">{{ __('Menu') }}</span>
        </button>
        <nav id="xs-nav" class="xs-nav" aria-label="{{ __('Main menu') }}">
            @foreach($nav as [$route, $label, $active])
                <a href="{{ route($route) }}" @class(['active' => request()->routeIs(...$active)]) @if(request()->routeIs(...$active)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <a class="xs-btn xs-btn-accent xs-nav-cta" href="{{ route('inquiry') }}"><i class="bi bi-send"></i> {{ __('Send Inquiry') }}</a>
        </nav>
    </div>
</header>
