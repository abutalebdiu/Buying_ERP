@extends('admin.layouts.app', ['title' => 'Purchase & Sale Summary'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Purchase & Sale Summary', 'icon' => 'bi-arrow-left-right', 'url' => 'admin.reports.purchasesell'])

    <div class="rpt-body">
        @unless ($ordersAreSales)
            @include('report.inc.orders_not_sales')
        @endunless
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    @include('report.purchasesell.table', ['fmt' => fn ($v) => number_format((float) $v, 2)])
                </div>
                <small class="text-muted">@lang('Left to pay and left to collect are this period\'s purchases and sales less their returns and the money paid or collected in the same period. Net sales less net purchases is not profit: see the Income Statement for that.')</small>
            </div>
        </div>
    </div>
@endsection
