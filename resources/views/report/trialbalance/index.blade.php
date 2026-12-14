@extends('admin.layouts.app', ['title' => 'Trial Balance'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Trial Balance', 'url' => 'admin.reports.trialbalance'])

    @if (!$report['balanced'])
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-octagon"></i>
            <strong>@lang('The trial balance does not balance.')</strong>
            @lang('Debits come to') {{ number_format($report['totals']['closing_debit'], 2) }},
            @lang('credits to') {{ number_format($report['totals']['closing_credit'], 2) }} —
            @lang('a difference of') <strong>{{ number_format(abs($report['difference']), 2) }}</strong>.
            @lang('The journal engine refuses an unbalanced entry, so something has written it directly. Run')
            <code>php artisan accounting:backfill</code> @lang('and report this.')
        </div>
    @endif

    @if ($report['broken'])
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-octagon"></i>
            @lang('These entries do not balance on their own:')
            @foreach ($report['broken'] as $entry)
                <a href="{{ route('admin.journal.show', $entry->id) }}" class="alert-link">{{ $entry->entry_no }}</a>
                ({{ number_format($entry->debit, 2) }} / {{ number_format($entry->credit, 2) }}){{ !$loop->last ? ',' : '' }}
            @endforeach
        </div>
    @endif

    <div class="row g-3 mb-3">
        @foreach ([
            ['Entries In Period', number_format($report['entries']), 'primary', 'bi-journal-text', __('posted between these dates')],
            ['Period Debit', number_format($report['totals']['debit'], 2), 'info', 'bi-arrow-down-left', __('everything debited')],
            ['Period Credit', number_format($report['totals']['credit'], 2), 'info', 'bi-arrow-up-right', __('everything credited')],
            ['Difference', number_format(abs($report['difference']), 2), $report['balanced'] ? 'success' : 'danger', 'bi-scales',
                $report['balanced'] ? __('the books balance') : __('the books do not balance')],
        ] as [$label, $value, $tone, $icon, $hint])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-5 fw-bold text-{{ $tone }}">{{ $value }}</div>
                        <small class="text-muted">{{ $hint }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <h6 class="mb-0 me-auto">
                <i class="bi bi-list-columns-reverse"></i> @lang('Trial Balance') —
                {{ date('d M Y', strtotime($report['from'])) }} @lang('to') {{ date('d M Y', strtotime($report['to'])) }}
            </h6>
            @php $keep = request()->only(['start_date', 'end_date', 'range', 'filter']); @endphp
            <a href="{{ route('admin.reports.trialbalance', $keep + ['leaves' => request()->boolean('leaves') ? null : 1] + (request()->has('show_all') ? ['show_all' => 1] : [])) }}"
               class="btn btn-sm {{ request()->boolean('leaves') ? 'btn-primary' : 'btn-outline-secondary' }}">
                <i class="bi bi-dot"></i> @lang('Leaf accounts only')
            </a>
            <a href="{{ route('admin.reports.trialbalance', $keep + (request()->has('show_all') ? [] : ['show_all' => 1]) + (request()->boolean('leaves') ? ['leaves' => 1] : [])) }}"
               class="btn btn-sm {{ request()->has('show_all') ? 'btn-primary' : 'btn-outline-secondary' }}">
                <i class="bi bi-eye"></i> @lang('Show unused accounts')
            </a>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                @include('report.trialbalance.table', ['linked' => true])
            </div>

            <small class="text-muted">
                @lang('Opening and closing are shown net, on each account\'s own side; the period columns are what actually moved. Group rows are the sum of the accounts beneath them and are not added into the total.')
            </small>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .tb .num { text-align: right; white-space: nowrap; }
        .tb code { font-size: .82rem; }
        .tb tr.group { background: rgba(127, 127, 127, .08); font-weight: 600; }
        .tb tfoot th { background: rgba(127, 127, 127, .12); }
    </style>
@endpush
