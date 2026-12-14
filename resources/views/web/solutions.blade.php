@extends('web.layouts.master')

@php
    $solutionsMetaDescription = \Illuminate\Support\Str::limit(
        strip_tags(@$solutionContent->description ?: ''),
        150,
        '…',
        true
    ) ?: 'Technology and automation solutions for the Bangladesh apparel and textile industries.';
@endphp
@section('meta_description', $solutionsMetaDescription)

@section('content')
<section class="products-page-hero">
    <span class="about-kicker">{{ @$solutionContent->label }}</span>
    <h1>{{ @$solutionContent->title ?: 'Solutions' }}</h1>
    <p>{{ @$solutionContent->description }}</p>
</section>

@if(count($solutions))
<section class="about-solutions">
    @foreach($solutions as $solution)
        <article class="reveal">
            <span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
            <h3>{{ $solution['title'] }}</h3>
            <p>{{ $solution['text'] }}</p>
        </article>
    @endforeach
</section>
@endif
@endsection
