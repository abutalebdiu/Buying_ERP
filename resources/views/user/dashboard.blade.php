@extends('user.layouts.app', ['title' => 'Dashboard'])
@section('content')

    <div class="mb-3">
        <h5 class="mb-1">@lang('Welcome'), {{ $user->company_name ?: $user->name }}</h5>
        <p class="text-muted mb-0 small">
            @lang('Everything invoiced to you, everything you have paid, and what is still outstanding.')
        </p>
    </div>

    {{-- The four figures a customer opens the portal to check. --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('Total Orders')</small>
                    <h4 class="mb-0">{{ number_format($totalOrders) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('Total Invoiced')</small>
                    <h4 class="mb-0">{{ number_format($totalInvoiced, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('Total Paid')</small>
                    <h4 class="mb-0 text-success">{{ number_format($totalPaid, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100 {{ $totalDue > 0 ? 'border-danger' : '' }}">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('Outstanding')</small>
                    <h4 class="mb-0 {{ $totalDue > 0 ? 'text-danger' : 'text-success' }}">
                        {{ number_format($totalDue, 2) }}
                    </h4>
                    @if ($openingDue > 0)
                        <small class="text-muted">@lang('includes opening') {{ number_format($openingDue, 2) }}</small>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($advanceBalance > 0)
        <div class="alert alert-info py-2">
            @lang('You have an advance balance of') <strong>{{ number_format($advanceBalance, 2) }}</strong>
            @lang('which will be adjusted against your next order.')
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <strong class="small">@lang('Recent Orders')</strong>
                    <a href="{{ route('user.orders') }}" class="btn btn-sm btn-outline-primary">@lang('View all')</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>@lang('Order')</th>
                                <th>@lang('Date')</th>
                                <th class="text-end">@lang('Amount')</th>
                                <th>@lang('Status')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentOrders as $o)
                                <tr>
                                    <td><a href="{{ route('user.order.show', $o->id) }}">{{ $o->oid ?: $o->invoice_no }}</a></td>
                                    <td>{{ $o->date }}</td>
                                    <td class="text-end">{{ number_format($o->net_amount, 2) }}</td>
                                    <td><span class="badge bg-secondary">{{ $o->payment_status }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">@lang('No orders yet.')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <strong class="small">@lang('Recent Payments')</strong>
                    <a href="{{ route('user.payments') }}" class="btn btn-sm btn-outline-primary">@lang('View all')</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>@lang('Ref')</th>
                                <th>@lang('Date')</th>
                                <th class="text-end">@lang('Amount')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentPayments as $p)
                                <tr>
                                    <td>{{ $p->tnx_no }}</td>
                                    <td>{{ $p->date }}</td>
                                    <td class="text-end">
                                        {{ number_format((float) $p->amount + (float) $p->less_amount + (float) $p->advance_amount, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">@lang('No payments yet.')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
