{{-- Overall note and the saved terms. Expects: $note, $termSets = ['Heading' => array|null] --}}
@if (filled($note))
    <div class="card">
        <div class="card-header"><h5 class="mb-0">@lang('Note')</h5></div>
        <div class="card-body" style="white-space: pre-line">{{ $note }}</div>
    </div>
@endif

@foreach ($termSets as $heading => $terms)
    <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __($heading) }}</h5></div>
        <div class="card-body">
            @forelse ($terms ?? [] as $term)
                <div class="row border-bottom py-1">
                    <div class="col-md-3 fw-bold">{{ $term['title'] }}</div>
                    <div class="col-md-9" style="white-space: pre-line">{{ $term['body'] }}</div>
                </div>
            @empty
                <span class="text-muted">@lang('No terms selected for this document.')</span>
            @endforelse
        </div>
    </div>
@endforeach
