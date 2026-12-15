@extends('admin.layouts.app', ['title' => 'Inventory Valuation'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Inventory Valuation', 'url' => 'admin.reports.inventoryvalue', 'icon' => 'bi-box-seam', 'ownFilters' => ['as_at'], 'asOf' => $report['as_at']])

    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @unless ($report['agrees'])
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            @lang('The stock records and the Inventory account disagree by')
            <strong>{{ $money(abs($report['difference'])) }}</strong>.
            @lang('Stock worth') {{ $money($report['stock']) }} @lang('is on hand, but the books carry')
            {{ $money($report['ledger']) }}.
            @lang('Something has moved goods without a journal entry, or a sale was costed before its purchase was recorded. Post the difference with a manual journal entry against 1140 Inventory once you know which.')
        </div>
    @endunless

    <div class="row g-3 mb-3">
        @foreach ([
            ['Stock at FIFO', $report['stock'], 'primary', 'bi-box-seam'],
            ['Inventory Account', $report['ledger'], 'info', 'bi-journal-text'],
            ['Difference', abs($report['difference']), $report['agrees'] ? 'success' : 'warning', 'bi-scales'],
            ['Products On Hand', $report['rows']->count(), 'secondary', 'bi-list-ol'],
        ] as [$label, $value, $tone, $icon])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-5 fw-bold text-{{ $tone }}">{{ is_int($value) ? $value : $money($value) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <h6 class="mb-0 me-auto">
                <i class="bi bi-box-seam"></i> @lang('Inventory Valuation') —
                @lang('as at') {{ date('d M Y', strtotime($report['as_at'])) }}
            </h6>
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="as_at" value="{{ $report['as_at'] }}">
                @if (request()->has('show_all'))<input type="hidden" name="show_all" value="1">@endif
                <input type="search" name="search" class="form-control form-control-sm" style="min-width:180px"
                       value="{{ request('search') }}" placeholder="@lang('Name or code')" aria-label="@lang('Search')">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                @include('report.inventory.table')
            </div>
            <small class="text-muted">
                @lang('First in, first out: what is left is valued at the most recent purchases. A sale takes its cost from the oldest layers on hand, and that cost is stored on the sale, so it never changes afterwards.')
            </small>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .inv .num { text-align: right; white-space: nowrap; }
        .inv code { font-size: .82rem; }
        .inv tfoot th { background: rgba(127, 127, 127, .12); }
    </style>
@endpush
