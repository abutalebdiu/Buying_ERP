{{-- About block for pages built under Website → Pages. --}}
@php $about = \App\Lib\Site::content('about_section'); @endphp
@if($about)
<section class="xs-section">
    <div class="container">
        @include('web.partials.section_head', ['head' => ['data' => $about, 'text' => null]])
        @foreach(\App\Lib\Site::paragraphs($about, 'description') as $para)<p class="xs-lead">{{ $para }}</p>@endforeach
        <a class="xs-link" href="{{ route('aboutus') }}">{{ __('Learn more') }} <i class="bi bi-arrow-right"></i></a>
    </div>
</section>
@endif
