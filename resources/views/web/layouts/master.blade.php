<!DOCTYPE html>
{{--
    The export website. One light, corporate look (navy, white and one amber
    accent) that does not follow the admin portal's colours or dark mode.
    Bootstrap is loaded for the grid and for the few pages written in its markup
    (sign-in, cookie and policy pages); everything else is in export.css.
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
            'category' => $seoCategory ?? null,
            'faqs' => $faqs ?? null,
        ]);
    @endphp
    @include('web.partials.seo')
    @include('web.partials.tracking', ['private' => $meta['private']])

    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/global/css/bootstrap.min.css') }}">
    @stack('style-lib')
    <link rel="stylesheet" href="{{ asset('assets/web/css/export.css') }}?v={{ @filemtime(public_path('assets/web/css/export.css')) }}">
    @stack('styles')
    @stack('style')
</head>
<body class="xs {{ \App\Lib\Site::isBn() ? 'is-bn' : '' }}">
    <a class="xs-skip" href="#main-content">{{ __('Skip to content') }}</a>
    @include('web.partials.header')

    <main id="main-content" tabindex="-1">
        @yield('content')
    </main>

    @include('web.partials.footer')

    @if($wa = \App\Lib\Site::whatsapp())
        <a class="xs-wa" href="{{ $wa }}" target="_blank" rel="noopener" aria-label="{{ __('Chat on WhatsApp') }}"><i class="bi bi-whatsapp"></i></a>
    @endif

    <script src="{{ asset('assets/web/js/track.js') }}?v={{ @filemtime(public_path('assets/web/js/track.js')) }}" data-url="{{ route('track.click') }}" data-view="{{ route('track.view') }}" data-search="{{ route('track.search') }}" defer></script>
    <script src="{{ asset('assets/global/js/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/global/js/bootstrap.bundle.min.js') }}"></script>
    @stack('script-lib')
    <script src="{{ asset('assets/web/js/export.js') }}?v={{ @filemtime(public_path('assets/web/js/export.js')) }}" defer></script>
    @include('partials.notify', ['noErrorToasts' => true])
    @stack('scripts')
    @stack('script')
</body>
</html>
