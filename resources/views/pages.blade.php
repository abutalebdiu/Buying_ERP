@extends('web.layouts.frontend',['title'=>@$title])

@section('content')
    @if($sections != null)
        @foreach(json_decode($sections) as $sec)
            @includeIf('sections.' . $sec)
        @endforeach
    @endif
@endsection
