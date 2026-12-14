@extends('admin.layouts.app', ['title' => 'Profit & Loss Report'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Profit & Loss Report', 'url' => 'admin.reports.profitloss'])

    @foreach ($report['warnings'] as $warning)
        <div class="alert alert-warning py-2"><i class="bi bi-exclamation-triangle"></i> {{ $warning }}</div>
    @endforeach

    <div class="row g-3 mb-3">
        @foreach ([
            ['Net Sales', $report['sales']['net'], 'primary'],
            ['Gross Profit', $report['gross'], $report['gross'] < 0 ? 'danger' : 'info'],
            ['Total Expenses', $report['expense_total'], 'warning'],
            [$report['net'] < 0 ? 'Net Loss' : 'Net Profit', abs($report['net']), $report['net'] < 0 ? 'danger' : 'success'],
        ] as [$label, $value, $tone])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <span class="text-muted d-block">{{ __($label) }}</span>
                        <strong class="fs-4 text-{{ $tone }}">{{ number_format($value, 2) }}</strong>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">@lang('Statement') — {{ $report['from'] }} @lang('to') {{ $report['to'] }}</h6></div>
        <div class="card-body">
            <div class="row justify-content-center">
                <div class="col-xl-9">
                    @include('report.profitloss.statement')
                    <small class="text-muted">
                        @lang('VAT and AIT are not income. Salary and monthly bills count when the last day of their month is inside the period. Loan interest counts on the loan date.')
                    </small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <ul class="nav nav-tabs mb-3" role="tablist">
                @foreach (['products' => 'Profit By Products', 'categories' => 'Profit By Category', 'brands' => 'Profit By Brands'] as $key => $text)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#by-{{ $key }}" type="button" role="tab">
                            {{ __($text) }}
                        </button>
                    </li>
                @endforeach
            </ul>
            <div class="tab-content">
                @foreach (['products' => 'Product', 'categories' => 'Category', 'brands' => 'Brand'] as $key => $heading)
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="by-{{ $key }}" role="tabpanel">
                        <div class="table-responsive">
                            @include('report.profitloss.breakdown', ['rows' => $report[$key], 'heading' => $heading])
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .pl td, .pl th { text-align: left !important; }
        .pl .num { text-align: right !important; width: 30%; }
        .pl .head th { background: rgba(127, 127, 127, .12); }
        .pl .total th { background: rgba(25, 135, 84, .12); font-size: 1.05rem; }
    </style>
@endpush
