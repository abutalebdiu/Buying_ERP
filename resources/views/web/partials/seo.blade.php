{{-- Title, description, share preview and structured data. Expects $meta from App\Lib\Seo. --}}
<title>{{ $meta['title'] }}</title>
<meta name="description" content="{{ $meta['description'] }}">
<link rel="canonical" href="{{ $meta['canonical'] }}">
@if($meta['robots'])
<meta name="robots" content="{{ $meta['robots'] }}">
@endif

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ \App\Lib\Seo::siteName() }}">
<meta property="og:title" content="{{ $meta['title'] }}">
<meta property="og:description" content="{{ $meta['description'] }}">
<meta property="og:url" content="{{ $meta['canonical'] }}">
<meta property="og:image" content="{{ $meta['image'] }}">
@if($meta['width'])
<meta property="og:image:width" content="{{ $meta['width'] }}">
<meta property="og:image:height" content="{{ $meta['height'] }}">
@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $meta['title'] }}">
<meta name="twitter:description" content="{{ $meta['description'] }}">
<meta name="twitter:image" content="{{ $meta['image'] }}">

@foreach($meta['schema'] as $block)
{{-- JSON_HEX_TAG keeps any "<" in the content from closing the script element. --}}
<script type="application/ld+json">{!! json_encode($block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endforeach
