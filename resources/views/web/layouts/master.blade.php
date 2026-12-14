<!DOCTYPE html>
{{--
    The public site carries Tetra's own brand (navy / red from the logo) and is
    always light. It used to inherit the admin portal's accent colour and dark
    mode through theme_head, so changing a back-office preference re-coloured
    the marketing site.
--}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $meta = \App\Lib\Seo::meta([
            'title' => $pageTitle ?? $title ?? null,
            'description' => $__env->yieldContent('meta_description'),
            'image' => $__env->yieldContent('meta_image'),
            'product' => $product ?? null,
            'event' => $event ?? null,
            'category' => $seoCategory ?? null,
            'faqs' => $faqs ?? null,
        ]);
    @endphp
    @include('web.partials.seo')
    @include('web.partials.tracking', ['private' => $meta['private']])

    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <script>
        // Enables the CSS entrance animations; without JS (or with reduced motion) the page is simply static.
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('js-motion');
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://code.jquery.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick-theme.min.css">
    @stack('style-lib')
    <link rel="stylesheet" href="{{ asset('assets/web/css/style.css') }}">
    {{-- theme.css still styles the few Bootstrap-markup pages (login, cookie, policy) --}}
    <link rel="stylesheet" href="{{ asset('assets/global/css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/web/css/dna.css') }}?v={{ @filemtime(public_path('assets/web/css/dna.css')) }}">
    @stack('styles')
    @stack('style')
</head>
<body class="site">
    <a class="skip-link" href="#main-content">Skip to content</a>
    @include('web.partials.header')

    <div id="main-content" tabindex="-1"></div>

    @yield('content')

    @include('web.partials.partners_strip')

    @include('web.partials.footer')

    @include('web.partials.contact_tabs')

    <script src="{{ asset('assets/web/js/track.js') }}?v={{ @filemtime(public_path('assets/web/js/track.js')) }}" data-url="{{ route('track.click') }}" data-view="{{ route('track.view') }}" data-search="{{ route('track.search') }}" defer></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    @stack('script-lib')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js" defer></script>
    <script src="{{ asset('assets/web/js/script.js') }}?v={{ @filemtime(public_path('assets/web/js/script.js')) }}" defer></script>
    {{-- Three.js scene for hero bands; loads itself only when a [data-fabric] is on screen --}}
    <script type="module" src="{{ asset('assets/web/js/fabric.js') }}?v={{ @filemtime(public_path('assets/web/js/fabric.js')) }}"></script>
    @include('partials.notify')
    @stack('scripts')
    @stack('script')
</body>
</html>
