@extends('admin.layouts.app', ['title' => 'Financial Ratios'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Financial Ratios', 'url' => 'admin.reports.ratios'])

    @php
        $money = fn ($v) => number_format((float) $v, 2);
        $capital = $report['capital'];
    @endphp

    <div class="row g-3 mb-3">
        @foreach ([
            ['Gross Margin', $report['margin']['total']['margin'], '%', 'primary', 'bi-percent'],
            ['Operating Profit', $report['income']['operating_profit'], '', 'info', 'bi-gear'],
            ['Return on Capital', $report['ratios'][0]['value'], '%', 'success', 'bi-graph-up-arrow'],
            ['Owner\'s Money In', $capital['net'], '', 'secondary', 'bi-person-badge'],
        ] as [$label, $value, $unit, $tone, $icon])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-5 fw-bold text-{{ $tone }}">
                            {{ $value === null ? '—' : number_format($value, 2) . $unit }}
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">
                <i class="bi bi-speedometer2"></i> @lang('Ratios') —
                {{ date('d M Y', strtotime($report['from'])) }} @lang('to') {{ date('d M Y', strtotime($report['to'])) }}
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">@include('report.ratios.table')</div>
            <small class="text-muted">
                @lang('Every figure comes from the statements, which come from the trial balance. A ratio with no bottom half to divide by is shown as a dash rather than a zero, because they are not the same thing.')
            </small>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <h6 class="mb-0 me-auto"><i class="bi bi-box-seam"></i> @lang('Return By Product')</h6>
            @php $keep = request()->only(['start_date', 'end_date', 'range', 'filter']); @endphp
            @foreach (['products' => 'Product', 'categories' => 'Category', 'brands' => 'Brand'] as $key => $label)
                <a href="{{ route('admin.reports.ratios', $keep + ['kind' => $key]) }}"
                   class="btn btn-sm {{ $kind === $key ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __($label) }}</a>
            @endforeach
        </div>
        <div class="card-body">
            <div class="table-responsive">
                @include('report.ratios.margin', [
                    'rows' => $report['margin'][$kind],
                    'heading' => ['products' => 'Product', 'categories' => 'Category', 'brands' => 'Brand'][$kind],
                ])
            </div>
            <small class="text-muted">
                @lang('Each invoice\'s discount is shared over its lines in proportion, so these add up to the gross profit on the Income Statement. Cost is what the goods cost under FIFO on the day they were sold.')
            </small>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-person-badge"></i> @lang('Capital Account')</h6></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle ratio">
                    <thead>
                        <tr class="head">
                            <th>@lang('Account')</th>
                            <th class="num">@lang('Opening')</th>
                            <th class="num">@lang('Put In')</th>
                            <th class="num">@lang('Taken Out')</th>
                            <th class="num">@lang('Closing')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (["Owner's Capital" => $capital['capital'], 'Drawings' => $capital['drawings']] as $label => $row)
                            <tr>
                                <td>{{ __($label) }}</td>
                                <td class="num">{{ $money($row['opening']) }}</td>
                                <td class="num">{{ $money($row['in']) }}</td>
                                <td class="num">{{ $money($row['out']) }}</td>
                                <td class="num">{{ $money($row['closing']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="total">
                            <th colspan="4" class="text-end">@lang('Owner\'s money in the business')</th>
                            <th class="num">{{ $money($capital['net']) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <small class="text-muted">
                @lang('A deposit into an account credits Owner\'s Capital and a withdrawal debits Drawings, so capital in and out is already recorded there. There is no separate list of capital transactions, because one would count the same money twice.')
            </small>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .ratio .num { text-align: right; white-space: nowrap; }
        .ratio tfoot th { background: rgba(127, 127, 127, .12); }
    </style>
@endpush
