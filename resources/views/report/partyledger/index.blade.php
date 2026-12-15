@php
    $label = $side === 'customer' ? 'Customer' : 'Supplier';
    $route = "admin.reports.{$side}ledger";
@endphp
@extends('admin.layouts.app', ['title' => $label . ' Ledger'])
@section('panel')
    @include('report.inc.toolbar', [
        'title' => $label . ' Ledger',
        'icon' => $side === 'customer' ? 'bi-person-vcard' : 'bi-truck',
        'period' => $statement ? \App\Lib\ReportFormat::period(($statement['from'] ?? '') . 'to' . ($statement['to'] ?? '')) : null,
        'note' => $statement ? ($statement['party']->company_name ?: $statement['party']->name) : null,
        'noPrint' => true,
    ])

    <div class="card rpt-filters mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route($route) }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-4">
                    <label class="form-label mb-1 small" for="ledgerParty">{{ __($label) }}</label>
                    <select name="party" id="ledgerParty" class="form-select form-select-sm" required>
                        <option value="">@lang('Choose')</option>
                        @foreach ($parties as $party)
                            <option value="{{ $party->id }}" @selected($statement && $statement['party']->id === $party->id)>
                                {{ $party->company_name ?: $party->name }}@if ($party->mobile) — {{ $party->mobile }}@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label mb-1 small" for="ledgerFrom">@lang('From')</label>
                    <input type="date" name="start_date" id="ledgerFrom" class="form-control form-control-sm" value="{{ $statement['from'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label mb-1 small" for="ledgerTo">@lang('To')</label>
                    <input type="date" name="end_date" id="ledgerTo" class="form-control form-control-sm" value="{{ $statement['to'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label mb-1 small" for="ledgerBalance">@lang('Balance column')</label>
                    <select name="balance" id="ledgerBalance" class="form-select form-select-sm">
                        <option value="1">@lang('Show')</option>
                        <option value="0" @selected(!$withBalance)>@lang('Hide')</option>
                    </select>
                </div>
                <div class="col-auto d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> @lang('Show')</button>
                    @if ($statement)
                        <button type="submit" name="print" value="1" formtarget="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer"></i> @lang('Print')</button>
                        <button type="submit" name="pdf" value="1" class="btn btn-info btn-sm"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
                        <button type="submit" name="excel" value="1" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Excel</button>
                        @if (adminCan('admin.reports.ledgeremail'))
                            <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#ledgerEmail"><i class="bi bi-envelope"></i> @lang('Email')</button>
                        @endif
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if ($statement)
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                <div class="me-auto">
                    <h6 class="mb-0">{{ $statement['name'] }}</h6>
                    <small class="text-muted">{{ $statement['address'] }}</small>
                </div>
                <a href="{{ route($route) }}" class="btn btn-outline-secondary btn-sm">@lang('All balances')</a>
                @if ($side === 'customer' && adminCan('admin.customers.ledger'))
                    <a href="{{ route('admin.customers.ledger', ['id' => $statement['party']->id, 'view' => 'detail']) }}"
                        class="btn btn-outline-secondary btn-sm">@lang('Detailed view')</a>
                @elseif ($side === 'supplier')
                    <a href="{{ route($route, ['party' => $statement['party']->id, 'view' => 'detail']) }}"
                        class="btn btn-outline-secondary btn-sm">@lang('Detailed view')</a>
                @endif
            </div>
            <div class="card-body">
                @if ($statement['advance'] > 0)
                    <p class="small text-success mb-2">@lang('Unadjusted advance (not included in the balance)'):
                        <strong>{{ number_format($statement['advance'], 2) }}</strong></p>
                @endif
                <div class="table-responsive">
                    @include('report.partyledger.table', ['linked' => true])
                </div>
            </div>
        </div>
        @if (adminCan('admin.reports.ledgeremail'))
            @include('report.partyledger.email_modal')
        @endif
    @else
        <div class="card mb-3">
            <div class="card-header">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <h6 class="mb-0 me-auto">{{ $side === 'customer' ? __('Download every customer ledger') : __('Download every supplier ledger') }}</h6>
                    @if (adminCan('admin.reports.ledgerbulk'))
                        <a href="{{ route('admin.reports.ledgerbulk', ['side' => $side]) }}" class="btn btn-warning btn-sm">
                            <i class="bi bi-envelope"></i> {{ $side === 'customer' ? __('Email every customer') : __('Email every supplier') }}
                        </a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route($route) }}" class="row g-2 align-items-end">
                    <div class="col-6 col-lg-2">
                        <label class="form-label mb-1 small" for="allFrom">@lang('From')</label>
                        <input type="date" name="start_date" id="allFrom" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label mb-1 small" for="allTo">@lang('To')</label>
                        <input type="date" name="end_date" id="allTo" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 col-lg-3">
                        <label class="form-label mb-1 small" for="allInclude">@lang('Include')</label>
                        <select name="include" id="allInclude" class="form-select form-select-sm">
                            <option value="active">@lang('Any with a balance or a transaction')</option>
                            <option value="balance">@lang('Only those with a balance')</option>
                        </select>
                    </div>
                    <div class="col-auto d-flex gap-2">
                        <button type="submit" name="excel" value="1" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel"></i> @lang('Excel (a sheet each)')</button>
                        <button type="submit" name="pdf" value="1" class="btn btn-info btn-sm"><i class="bi bi-file-earmark-pdf"></i> @lang('PDF (a page each)')</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">{{ $side === 'customer' ? __('Customers with a balance') : __('Suppliers with a balance') }}
                    <small class="text-muted">({{ $balances->count() }})</small></h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover pledger">
                        <thead>
                            <tr>
                                <th>{{ __($label) }}</th>
                                <th>@lang('Mobile')</th>
                                <th class="num">{{ $side === 'customer' ? __('Due to us') : __('We owe') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($balances as $row)
                                <tr>
                                    <td class="details"><a href="{{ route($route, ['party' => $row['party']->id]) }}">{{ $row['party']->company_name ?: $row['party']->name }}</a></td>
                                    <td>{{ $row['party']->mobile }}</td>
                                    <td class="num">{{ number_format($row['balance'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center">@lang('No balance outstanding')</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="num">@lang('Net total')</th>
                                <th class="num">{{ number_format($balances->sum('balance'), 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <p class="small text-muted mb-0">@lang('A negative figure is a balance in the other direction.')</p>
            </div>
        </div>
    @endif
@endsection

@push('style')
    <style>
        .pledger .num { text-align: right; white-space: nowrap; }
        .pledger .date { white-space: nowrap; }
        .pledger td.details { white-space: normal; text-align: left; min-width: 220px; }
    </style>
@endpush

@push('script')
    <script>
        $(function () {
            // type a name or mobile number instead of scrolling hundreds of parties
            if ($.fn.select2) {
                $('#ledgerParty').select2({ width: '100%' });
            }
        });
    </script>
@endpush
