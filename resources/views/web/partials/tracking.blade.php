{{--
    Site verification, Google Analytics and Facebook Pixel. The codes are set
    under Website → SEO & Tracking and are shape-checked by App\Lib\Tracking.
    Signed-in staff are not counted.
--}}
@php
    $verifyGoogle = \App\Lib\Tracking::get('google_verification');
    $verifyFacebook = \App\Lib\Tracking::get('facebook_domain');
    $counted = !auth('admin')->check() && !$private;
    $ga4 = $counted ? \App\Lib\Tracking::get('ga4') : null;
    $pixel = $counted ? \App\Lib\Tracking::get('pixel') : null;
    $lead = session('lead_sent');
@endphp
@if($verifyGoogle)
<meta name="google-site-verification" content="{{ $verifyGoogle }}">
@endif
@if($verifyFacebook)
<meta name="facebook-domain-verification" content="{{ $verifyFacebook }}">
@endif
@if($ga4)
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4 }}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', @json($ga4));
    @if($lead) gtag('event', 'generate_lead', { lead_type: @json($lead) }); @endif
</script>
@endif
@if($pixel)
<script>
    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', @json($pixel));
    fbq('track', 'PageView');
    @if($lead) fbq('track', 'Lead'); @endif
</script>
@endif
