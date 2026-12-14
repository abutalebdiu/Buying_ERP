{{-- Tick, reword, reorder or add terms. Expects: $type, $document, $field, $heading --}}
@php
    $rows = \App\Lib\DocumentTerms::formRows(
        $type,
        $document->{$field},
        // A new document pre-filled from another already has its terms chosen.
        !$document->exists && $document->{$field} === null,
        old('_token') ? old($field, []) : null,
    );
@endphp
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <h6 class="mb-0 me-auto">{{ __($heading) }}</h6>
        @if (\Illuminate\Support\Facades\Route::has('admin.documentterm.index'))
            <a href="{{ route('admin.documentterm.index') }}" target="_blank" rel="noopener" class="small">
                <i class="fa fa-cog"></i> @lang('Manage default terms')
            </a>
        @endif
        <button type="button" class="btn btn-sm btn-outline-primary add-term" data-target="#{{ $field }}-list"
            data-field="{{ $field }}">
            <i class="fa fa-plus"></i> @lang('Add Custom Term')
        </button>
    </div>
    <div class="card-body">
        <p class="small text-muted">@lang('Only ticked terms are saved and printed. Editing the text here changes this document only.')</p>
        <div id="{{ $field }}-list" class="term-list">
            @foreach ($rows as $i => $row)
                @include('admin.orders.documents.term_row', ['field' => $field, 'i' => $i, 'row' => $row])
            @endforeach
        </div>
        <p class="text-muted small mb-0 term-empty {{ count($rows) ? 'd-none' : '' }}">@lang('No terms available.')</p>
    </div>
</div>
