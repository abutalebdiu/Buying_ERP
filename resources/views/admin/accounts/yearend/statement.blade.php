@extends('admin.layouts.app', ['title' => 'Closing Statement'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $money = fn ($v) => number_format((float) $v, 2);
        $year  = $report['year'];
    @endphp

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Closing Statement') — {{ $year->name }}</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <small class="text-muted">{{ $year->range() }}</small>
                </div>
            <a href="{{ route('admin.yearend.index', ['year_id' => $year->id]) }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> @lang('Back')
            </a>
            @foreach (['pdf' => 'PDF', 'excel' => 'Excel'] as $type => $label)
                <a href="{{ route('admin.yearend.statement', ['financialyear' => $year->id, 'print_type' => $type]) }}"
                   class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">
                    <i class="bi bi-download"></i> {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">@lang('Income Statement')</h6></div>
        <div class="card-body">
            <div class="table-responsive">
                @include('report.statements.income_table', ['report' => $report['income']])
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">@lang('Balance Sheet') — @lang('as at') {{ $year->end_date->format('d M Y') }}</h6></div>
        <div class="card-body">
            <div class="table-responsive">
                @include('report.statements.sheet_table', ['report' => $report['sheet']])
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">@lang('Trial Balance')</h6></div>
        <div class="card-body">
            <div class="table-responsive">
                @include('report.trialbalance.table', ['report' => $report['trial']])
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">
                @lang('The closing entry')
                @if ($report['closing'])
                    — <a href="{{ route('admin.journal.show', $report['closing']->id) }}">{{ $report['closing']->entry_no }}</a>
                @else
                    — <span class="text-muted">@lang('not posted yet')</span>
                @endif
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle closing">
                    <thead>
                        <tr>
                            <th style="width:90px">@lang('Code')</th>
                            <th>@lang('Account')</th>
                            <th class="text-end" style="width:150px">@lang('Debit')</th>
                            <th class="text-end" style="width:150px">@lang('Credit')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['preview']['lines'] as $line)
                            <tr class="{{ $line['code'] === '3300' ? 'table-active fw-semibold' : '' }}">
                                <td><code>{{ $line['code'] }}</code></td>
                                <td style="white-space: normal">{{ $line['name'] }}</td>
                                <td class="text-end">{{ $line['debit'] > 0 ? $money($line['debit']) : '' }}</td>
                                <td class="text-end">{{ $line['credit'] > 0 ? $money($line['credit']) : '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">@lang('Nothing to close')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>
@endsection

@push('style')
    <style>
        .closing tfoot th, .is tfoot th, .bs tfoot th, .tb tfoot th { background: rgba(127, 127, 127, .12); }
        .is .num, .bs .num, .tb .num, .closing .num { text-align: right; white-space: nowrap; }
        .is tr.section th, .bs tr.section th { background: rgba(127, 127, 127, .10); }
        .tb tr.group { background: rgba(127, 127, 127, .08); font-weight: 600; }
    </style>
@endpush
