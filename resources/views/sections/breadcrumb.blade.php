@php
    $breadcrumbTitle = $title ?? ($pageTitle ?? '');
@endphp
@include('web.partials.page_hero', ['head' => ['title' => __($breadcrumbTitle)]])
