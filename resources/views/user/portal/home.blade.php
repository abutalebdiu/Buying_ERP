@extends('user.layouts.app')
@section('content')
    <div class="mb-3">
        <h5 class="mb-1">@lang('Welcome'), {{ $user->company_name ?: $user->name }}</h5>
        <p class="text-muted mb-0 small">
            {{ $kind === 'buyer' ? __('Your orders, samples, shipments and invoices with us.') : __('Purchase orders we placed with you, and the production and QC on them.') }}
        </p>
    </div>

    @php
        $tiles = $kind === 'buyer'
            ? [
                ['Open Orders', $openOrders, route('user.buyer.orders'), 'bi-bag-check', false],
                ['Samples waiting for your answer', $samplesWaiting, route('user.buyer.samples'), 'bi-palette', $samplesWaiting > 0],
                ['Shipments on the way', $shipmentsSoon, route('user.buyer.shipments'), 'bi-truck', false],
                ['Late plan steps', $lateTasks, route('user.buyer.orders'), 'bi-alarm', $lateTasks > 0],
            ]
            : [
                ['POs waiting for your answer', $posWaiting, route('user.factory.pos'), 'bi-clipboard-check', $posWaiting > 0],
                ['Open POs', $posOpen, route('user.factory.pos'), 'bi-clipboard', false],
                ['Pieces reported today', number_format($todayQty), route('user.factory.pos'), 'bi-gear', false],
                ['Failed QC in 30 days', $qcFailed, route('user.factory.inspections'), 'bi-patch-exclamation', $qcFailed > 0],
            ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($tiles as [$label, $value, $url, $icon, $alert])
            <div class="col-6 col-lg-3">
                <a href="{{ $url }}" class="card h-100 text-decoration-none {{ $alert ? 'border-warning' : '' }}">
                    <div class="card-body py-3">
                        <small class="text-muted d-block"><i class="bi {{ $icon }}"></i> @lang($label)</small>
                        <h4 class="mb-0 {{ $alert ? 'text-warning' : '' }}">{{ $value }}</h4>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    @if ($kind === 'buyer' && count($commissionOpen))
        <div class="alert alert-info py-2 small">
            @lang('Commission invoices still open'):
            @foreach ($commissionOpen as $code => $amt)<strong>{{ $code }} {{ number_format((float) $amt, 2) }}</strong>@if (! $loop->last), @endif @endforeach
            · <a href="{{ route('user.buyer.invoices') }}">@lang('See invoices')</a>
        </div>
    @endif

    <div class="card">
        <div class="card-header py-2"><strong class="small">@lang('Ship dates in the next 30 days')</strong></div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <tbody>
                    @forelse ($upcoming as $u)
                        <tr>
                            @if ($kind === 'buyer')
                                <td><a href="{{ route('user.buyer.order', $u->id) }}">{{ $u->oid }}</a></td>
                                <td>{{ $u->style_no }}</td>
                                <td class="text-end">{{ number_format((float) $u->qty) }} @lang('pcs')</td>
                            @else
                                <td><a href="{{ route('user.factory.po', $u->id) }}">{{ $u->code }}</a></td>
                                <td>{{ $u->oid }}</td>
                                <td>@if (! $u->factory_answer)<span class="badge bg-warning">@lang('Waiting for you')</span>@endif</td>
                            @endif
                            <td class="text-end">{{ showDateTime($u->ship_on, 'd M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td class="text-center text-muted py-3">@lang('Nothing due in the next 30 days.')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
