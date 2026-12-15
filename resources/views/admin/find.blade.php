@extends('admin.layouts.app', ['title' => 'Search'])
@section('panel')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.find') }}" class="d-flex gap-2">
                <input type="search" name="q" value="{{ $q }}" maxlength="80" minlength="2" required autofocus class="form-control"
                       placeholder="@lang('Order, PO, style, LC, EXP, B/L, invoice or party')" aria-label="@lang('Search')">
                <button class="btn btn-primary"><i class="bi bi-search"></i> @lang('Search')</button>
            </form>
        </div>
    </div>
    @if (mb_strlen(trim($q)) >= 2)
        @forelse ($groups as $g)
            <div class="card mb-3">
                <div class="card-header py-2"><strong>{{ $g['label'] }}</strong> <span class="badge bg-light text-dark">{{ count($g['rows']) }}</span></div>
                <ul class="list-group list-group-flush">
                    @foreach ($g['rows'] as $r)
                        <li class="list-group-item d-flex justify-content-between gap-2">
                            <a href="{{ $r['url'] }}" class="fw-semibold">{{ $r['title'] }}</a>
                            <span class="text-muted small text-truncate">{{ $r['extra'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <div class="card"><div class="card-body text-center text-muted">@lang('Nothing found for') "{{ $q }}".</div></div>
        @endforelse
    @endif
@endsection
