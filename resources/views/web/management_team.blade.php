@extends('web.layouts.master')

@section('content')
<main>
    <section class="about-hero">
        <div>
            <span class="about-kicker">{{ @$teamContent->kicker }}</span>
            <h1>{{ @$teamContent->title ?: 'Management Team' }}</h1>
            <p>{{ @$teamContent->description }}</p>
        </div>
    </section>

    @foreach($featured as $leader)
        <section class="md-card reveal">
            <div class="md-head">
                <div class="md-photo">
                    @if($leader['photo'])<img src="{{ $leader['photo'] }}" alt="{{ $leader['name'] }}">@else<span>{{ \Illuminate\Support\Str::substr($leader['name'], 0, 1) }}</span>@endif
                </div>
                <div class="md-title">
                    <h2>{{ $leader['designation'] }} Speech</h2>
                    <div class="md-name">{{ $leader['name'] }}</div>
                    @include('web.partials.team_contact', ['m' => $leader])
                </div>
            </div>
            @if($leader['speech'])
                <div class="md-speech">
                    @foreach(preg_split('/\R{2,}/', trim($leader['speech'])) as $paragraph)
                        <p>{!! nl2br(e($paragraph)) !!}</p>
                    @endforeach
                </div>
                <div class="md-sign">
                    <strong>{{ $leader['name'] }}</strong>
                    <span>{{ $leader['designation'] }}</span>
                    <span>{{ @$site->company_name ?: 'Tetra Technology Ltd.' }}</span>
                </div>
            @endif
        </section>
    @endforeach

    <section class="team-grid">
        @foreach($members as $member)
            <article class="team-card reveal">
                <div class="team-photo">
                    @if($member['photo'])<img src="{{ $member['photo'] }}" alt="{{ $member['name'] }}" loading="lazy">@else<span>{{ \Illuminate\Support\Str::substr($member['name'], 0, 1) }}</span>@endif
                </div>
                <h3>{{ $member['name'] }}</h3>
                <span class="team-role">{{ $member['designation'] }}</span>
                @include('web.partials.team_contact', ['m' => $member])
            </article>
        @endforeach
    </section>
</main>
@endsection
