@extends('web.layouts.frontend', ['title' => 'Cookie Policy'])


@section('content')
    @include('sections.breadcrumb',['title' => 'Cookie Policy'])

    <section class="py-5">
        <div class="container">
            {!! \App\Lib\CmsText::html(@$cookie->data_values->description) !!}
        </div>
    </section>
@endsection
