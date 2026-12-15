@extends('web.layouts.master')
@php use App\Lib\Site; @endphp

@section('content')
@include('web.partials.page_hero', ['head' => ['kicker' => Site::t($faqContent, 'kicker'), 'title' => Site::t($faqContent, 'title') ?: __('FAQ'), 'text' => Site::t($faqContent, 'description'), 'crumb' => __('FAQ')]])
<section class="xs-section">
    <div class="container xs-narrow">
        @include('web.partials.faq_list', ['faqs' => $faqs])
    </div>
</section>
@endsection
