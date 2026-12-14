{{--
    Theme wiring for the <head>. Included by every portal layout.

    The server writes the stored preference onto <html> so the first paint is
    already correct. The inline script then reconciles with localStorage, which
    is what makes a change taken on one page still apply on the next before
    anything is drawn — without it the page flashes the old colour.

    It must stay inline and stay here, above the stylesheets: an external file
    would load too late to prevent the flash.
--}}
@php use App\Lib\Theme; @endphp

<script>
    (function () {
        try {
            var root = document.documentElement;
            var mode = localStorage.getItem('themeMode');
            var color = localStorage.getItem('themeColor');
            if (mode) root.setAttribute('data-theme', mode);
            if (color && /^#[0-9a-f]{6}$/i.test(color)) root.style.setProperty('--brand', color);
        } catch (e) { /* private mode: the server-rendered theme stands */ }
    })();
</script>

<link rel="stylesheet" href="{{ assetv('assets/global/css/theme.css') }}">
