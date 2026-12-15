@php
    $lang = session()->get('lang') == 'ar' ? 'ar' : 'en';

    // UX-05: select2 and nicEdit (about 110 KB) load only on a screen that uses them. By now every
    // child view has rendered, so its sections and pushed scripts can be read. The test is
    // deliberately loose (the bare word): a false positive loads a library, a false negative
    // would break a screen.
    $screenText = $__env->yieldContent('content') . $__env->yieldPushContent('style-lib')
        . $__env->yieldPushContent('script-lib') . $__env->yieldPushContent('style')
        . $__env->yieldPushContent('script');
    $needSelect2 = pageUsesAsset($screenText, 'select2');
    $needNicEdit = pageUsesAsset($screenText, 'nicEdit');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($lang == 'ar') dir="rtl" @endif
      data-theme="{{ \App\Lib\Theme::mode() }}" style="--brand: {{ \App\Lib\Theme::color() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ siteFavicon() }}">
    {{-- Add to home screen on a phone (QC and production on the floor). The service worker keeps only an offline notice. --}}
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#0f2754">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/app/icon-192.png') }}">
    <title>{{ __(@$title ?? '') }} - {{ gs('site_name') }} </title>
    {{-- Local files carry ?v=<mtime> (assetv) so public/.htaccess can let browsers keep them. --}}
    <link rel="stylesheet" href="{{ assetv('assets/global/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/bootstrap-extended.css') }}">
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/bootstrap-toggle.min.css') }}">
    <link rel="stylesheet" href="{{ assetv('assets/global/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ assetv('assets/global/css/line-awesome.min.css') }}">
    {{-- Only the LineIcons font the breadcrumb separator uses; boxicons was dead weight (icons-lite.css says why). --}}
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/icons-lite.css') }}">
    {{-- UX-05: Roboto is still from a CDN because the font is not on disk (docs/tools/verify_admin_assets.php).
         bootstrap-icons 1.11.3 is imported by style.css, also from a CDN; a second 1.5.0 link used to sit
         here and was overridden by it, so it is gone. --}}
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/flatpickr.min.css') }}">
    @stack('style-lib')
    @if ($needSelect2)
        <link rel="stylesheet" href="{{ assetv('assets/admin/css/select2.min.css') }}">
    @endif
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/style.css') }}">

    {{-- Design system last, so its tokens win over the shipped stylesheet. --}}
    @include('partials.theme_head')
    @if ($needSelect2)
        <style>
            .select2-container--default .select2-selection--single .select2-selection__rendered{
                padding: 6px !important;
            }
            .select2-container--default .select2-selection--single {
                border-radius: .375rem !important;
                height: 42px !important;
            }

            .select2-container--default .select2-selection--single .select2-selection__arrow {
                top: 9px !important;
            }
        </style>
    @endif
    @stack('style')
</head>

<body>
    <div class="wrapper">
        @yield('content')
    </div>

    <script src="{{ assetv('assets/global/js/jquery.min.js') }}"></script>
    <script src="{{ assetv('assets/global/js/bootstrap.bundle.min.js') }}"></script>

    {{-- panel --}}
    <script src="{{ assetv('assets/admin/js/simplebar.min.js') }}"></script>
    <script src="{{ assetv('assets/admin/js/metisMenu.min.js') }}"></script>
    <script src="{{ assetv('assets/admin/js/perfect-scrollbar.js') }}"></script>

    <script src="{{ assetv('assets/admin/js/bootstrap-toggle.min.js') }}"></script>


    @include('partials.notify')

    @stack('script-lib')

    @if ($needNicEdit)
        <script src="{{ assetv('assets/admin/js/nicEdit.js') }}"></script>
    @endif
    <script src="{{ assetv('assets/admin/js/cuModal.js') }}"></script>

    @if ($needSelect2)
        <script src="{{ assetv('assets/admin/js/select2.min.js') }}"></script>
    @endif


    <script src="{{ assetv('assets/admin/js/flatpickr.js') }}"></script>

    <script src="{{ assetv('assets/admin/js/app.js') }}"></script>
    {{-- One click, one request: stops a second submit of any POST form (FUN-03). --}}
    <script src="{{ assetv('assets/admin/js/submit-guard.js') }}"></script>

    {{-- LOAD NIC EDIT --}}


    <script>
        "use strict";

        $(".langSel").on("click", function() {
            var langCode = $(this).data('lang');
            window.location.href = "{{ route('home') }}/change/" + langCode;
        });

        @if ($needNicEdit)
        bkLib.onDomLoaded(function() {
            $(".nicEdit, nicEdit2").each(function(index) {
                $(this).attr("id", "nicEditor" + index);
                new nicEditor({
                    fullPanel: true
                }).panelInstance('nicEditor' + index, {
                    hasPanel: true
                });
            });
        });
        (function($) {
            $(document).on('mouseover ', '.nicEdit-main,.nicEdit-panelContain', function() {
                $('.nicEdit-main').focus();
            });
        })(jQuery);
        @endif
    </script>



    @stack('script')
    <script src="{{ assetv('assets/admin/js/global-search.js') }}"></script>
    <script>
        if ('serviceWorker' in navigator && location.protocol === 'https:') {
            window.addEventListener('load', function () { navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function () {}); });
        }
    </script>

</body>

</html>
