@extends('admin.layouts.app', ['title' => 'Order Profit'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @include('report.inc.print_frame', ['title' => 'Order Profit', 'period' => \App\Lib\ReportFormat::period(null, now()->toDateString()), 'filters' => array_filter(['Search' => request('q')])])
    @php
        use App\Support\Export;
        use App\Support\Finance;
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Order Profit')</h5>
                        <div class="erp-sub">@lang('Confirmed orders: what the books earned on each, against the costs entered in post costing. Amounts in taka.')</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> @lang('Print')</button>
                    <form method="GET" class="d-flex gap-1">
                        <input type="search" name="q" value="{{ $q }}" maxlength="100" class="form-control form-control-sm" placeholder="@lang('Order or buyer')" aria-label="@lang('Search')">
                        <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
                    </form>
                    @if (adminCan('admin.finance.desk'))<a href="{{ route('admin.finance.desk') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-speedometer2"></i> @lang('Finance Desk')</a>@endif
                </div>
            </div>
            <div class="card-body">
                @if ($rows->isEmpty())
                    <div class="text-muted small">{{ $q !== '' ? __('No confirmed order matches.') : __('No confirmed order yet.') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr>
                                <th>@lang('Order')</th><th>@lang('Buyer')</th><th>@lang('Business')</th>
                                <th class="text-end">@lang('Earned')</th><th class="text-end">@lang('Planned Cost')</th><th class="text-end">@lang('Actual Cost')</th><th class="text-end">@lang('Profit')</th><th class="text-end">@lang('Margin')</th>
                            </tr></thead>
                            <tbody>
                            @foreach ($rows as $o)
                                <tr>
                                    <td>@if (adminCan('admin.order.show'))<a href="{{ route('admin.order.show', $o->id) }}" class="fw-semibold">{{ $o->oid }}</a>@else<span class="fw-semibold">{{ $o->oid }}</span>@endif</td>
                                    <td>{{ $o->buyer ?: '-' }}</td>
                                    <td class="small">{{ __(Finance::MODELS[$o->business_model ?? ''] ?? ($o->business_model ?: '-')) }}@if ($o->business_model === 'agency' && $o->money_path)<div class="text-muted">{{ __(Finance::PATHS[$o->money_path ?? ''] ?? $o->money_path) }}</div>@endif</td>
                                    <td class="text-end">{{ Export::money($o->earned) }}</td>
                                    <td class="text-end">{{ Export::money($o->planned) }}</td>
                                    <td class="text-end">{{ Export::money($o->actual) }}</td>
                                    <td class="text-end fw-semibold {{ $o->profit < 0 ? 'text-danger' : 'text-success' }}">{{ Export::money($o->profit) }}</td>
                                    <td class="text-end">{{ $o->margin === null ? '-' : $o->margin . '%' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $orders->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
