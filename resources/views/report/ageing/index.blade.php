@extends('admin.layouts.app', ['title' => $title])
@section('panel')
    @php $receivable = $report['side'] === \App\Lib\Ageing::RECEIVABLE; @endphp

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <h5 class="mb-0">{{ __($title) }}
            <small class="text-muted">@lang('as at') {{ date('d M Y', strtotime($report['as_at'])) }}</small></h5>
        <a href="javascript:void(0)" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
            data-bs-target="#printModal"><i class="fa fa-print"></i> @lang('Report Print')</a>
    </div>

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route($route) }}" class="row g-2">
                <div class="col-12 col-md-4">
                    <input type="search" name="search" class="form-control form-control-sm" value="{{ request('search') }}"
                        placeholder="{{ $receivable ? __('Customer name or mobile') : __('Supplier name or mobile') }}"
                        aria-label="@lang('Search')">
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> @lang('Search')</button>
                    <a href="{{ route($route) }}" class="btn btn-outline-secondary btn-sm">@lang('Reset')</a>
                </div>
            </form>
        </div>
    </div>

    @if ($party)
        <div class="card" id="invoices">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="mb-0">@lang('Open invoices'): {{ $party->company_name ?: $party->name }}</h6>
                <a class="btn btn-outline-primary btn-sm" href="{{ $receivable
                    ? route('admin.customers.ledger', $party->id)
                    : route('admin.suppliers.statement', $party->id) }}">@lang('Full statement')</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle ageing">
                        <thead>
                            <tr class="head">
                                <th>@lang('Number')</th>
                                <th>@lang('Date')</th>
                                <th class="num">@lang('Age (days)')</th>
                                <th class="num">@lang('Invoice Total')</th>
                                <th class="num">@lang('Still Open')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($documents as $document)
                                <tr>
                                    <td><a href="{{ $receivable
                                        ? route('admin.order.show', $document['id'])
                                        : route('admin.purchase.show', $document['id']) }}">{{ $document['number'] ?: '#' . $document['id'] }}</a></td>
                                    <td>{{ date('d M Y', strtotime($document['date'])) }}</td>
                                    <td class="num">{{ $document['age'] }}</td>
                                    <td class="num">{{ number_format($document['total'], 2) }}</td>
                                    <td class="num">{{ number_format($document['due'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">@lang('No open invoice. The balance is brought forward or credit.')</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include('report.ageing.table', ['linked' => true])
            </div>
            <small class="text-muted">
                @lang('Age is counted from the invoice date. Brought forward / other is the part of the balance with no open invoice behind it; a minus figure there is credit. Click a name to see its invoices.')
            </small>
        </div>
    </div>

    @include('report.layouts.print', ['url' => $route])
@endsection

@push('style')
    <style>
        .ageing .num { text-align: right; white-space: nowrap; }
        .ageing tfoot th { background: rgba(127, 127, 127, .12); }
    </style>
@endpush
