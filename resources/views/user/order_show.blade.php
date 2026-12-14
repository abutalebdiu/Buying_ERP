@extends('user.layouts.app', ['title' => 'Order'])
@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h5 class="mb-0">@lang('Order') {{ $order->oid ?: $order->invoice_no }}</h5>
        <div class="d-flex gap-2">
            <a href="{{ route('user.orders') }}" class="btn btn-sm btn-outline-secondary">@lang('Back')</a>
            <button class="btn btn-sm btn-outline-primary" onclick="window.print()">@lang('Print')</button>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            <div class="card h-100">
                <div class="card-body py-3 small">
                    <div><span class="text-muted">@lang('Order Date'):</span> {{ $order->date }}</div>
                    <div><span class="text-muted">@lang('Invoice No'):</span> {{ $order->invoice_no ?: '—' }}</div>
                    <div><span class="text-muted">@lang('PO Number'):</span> {{ $order->po_number ?: '—' }}</div>
                    <div>
                        <span class="text-muted">@lang('Status'):</span>
                        <span class="badge bg-{{ $order->payment_status === 'Paid' ? 'success' : ($order->payment_status === 'Partial' ? 'warning' : 'danger') }}">
                            {{ $order->payment_status }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="card h-100">
                <div class="card-body py-3 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">@lang('Sub Total')</span><span>{{ number_format($order->sub_total, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">@lang('Discount')</span><span>{{ number_format($order->discount_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">@lang('VAT')</span><span>{{ number_format($order->vat_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">@lang('AIT')</span><span>{{ number_format($order->ait_amount, 2) }}</span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-semibold">
                        <span>@lang('Net Amount')</span><span>{{ number_format($order->net_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between text-success">
                        <span>@lang('Paid')</span><span>{{ number_format($order->paid_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between text-danger">
                        <span>@lang('Due')</span><span>{{ number_format($order->net_amount - $order->paid_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header py-2"><strong class="small">@lang('Items')</strong></div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>@lang('SL')</th>
                        <th>@lang('Product')</th>
                        <th class="text-end">@lang('Qty')</th>
                        <th class="text-end">@lang('Price')</th>
                        <th class="text-end">@lang('Amount')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($order->orderdetail as $d)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ optional($d->product)->name ?: '—' }}</td>
                            <td class="text-end">{{ $d->qty }}</td>
                            <td class="text-end">{{ number_format((float) $d->price, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $d->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">@lang('No items recorded.')</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header py-2"><strong class="small">@lang('Payments against this order')</strong></div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>@lang('Ref')</th>
                        <th>@lang('Date')</th>
                        <th class="text-end">@lang('Received')</th>
                        <th class="text-end">@lang('Deducted')</th>
                        <th class="text-end">@lang('Adjusted')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($order->orderpayments as $p)
                        <tr>
                            <td>{{ $p->tnx_no }}</td>
                            <td>{{ $p->date }}</td>
                            <td class="text-end">{{ number_format((float) $p->amount, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $p->less_amount, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $p->advance_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">@lang('No payments yet.')</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
