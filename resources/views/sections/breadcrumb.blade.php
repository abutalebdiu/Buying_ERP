@php
    $breadcrumbTitle = $title ?? ($pageTitle ?? '');
@endphp
<section class="products-page-hero">
    <h1>{{ __($breadcrumbTitle) }}</h1>
</section>
