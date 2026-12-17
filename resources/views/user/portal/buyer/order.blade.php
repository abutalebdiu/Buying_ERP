@extends('user.layouts.app')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <a href="{{ route('user.buyer.orders') }}" class="small"><i class="bi bi-arrow-left"></i> @lang('My Orders')</a>
            <h5 class="mb-0 mt-1">@lang('Order') {{ $order->oid }}</h5>
            <div class="text-muted small">@lang('Your PO'): {{ $order->po_number ?: '—' }}</div>
        </div>
        @include('user.portal.status', ['value' => $order->order_status, 'label' => $order->order_status])
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-muted d-block">@lang('Qty (pcs)')</small><strong>{{ number_format((float) $lines->sum('qty')) }}</strong>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-muted d-block">@lang('Value')</small>
            <strong>{{ $currency }} {{ number_format((float) $lines->sum(fn ($l) => $l->qty * $l->unit_price), 2) }}</strong>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-muted d-block">@lang('Terms')</small><strong>{{ $incoterm ?: '—' }} {{ $order->ship_mode ? '· ' . __(ucfirst($order->ship_mode)) : '' }}</strong>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-muted d-block">@lang('Port')</small>
            <strong>{{ $ports[$order->loading_port_id ?? ''] ?? '—' }} → {{ $ports[$order->destination_port_id ?? ''] ?? '—' }}</strong>
        </div></div></div>
    </div>

    <div class="card mb-3">
        <div class="card-header py-2"><strong class="small">@lang('Styles and Quantities')</strong></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>@lang('Style')</th>
                        <th>@lang('Colour')</th>
                        <th>@lang('Sizes')</th>
                        <th class="text-end">@lang('Qty (pcs)')</th>
                        <th class="text-end">@lang('Unit Price')</th>
                        <th class="text-end">@lang('Amount')</th>
                        <th>@lang('Ship Date')</th>
                        @if ($seesFactory)<th>@lang('Factory')</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lines as $l)
                        <tr>
                            <td><strong>{{ $l->style_no ?: $l->product }}</strong><div class="text-muted small">{{ $l->description }}</div></td>
                            <td>{{ $l->color ?: '—' }}</td>
                            <td class="small">
                                @foreach ($sizes[$l->id] ?? [] as $z){{ $z->size }}: {{ number_format((float) $z->qty) }}@if (! $loop->last), @endif @endforeach
                            </td>
                            <td class="text-end">{{ number_format((float) $l->qty) }}</td>
                            <td class="text-end">{{ number_format((float) $l->unit_price, 4) }}</td>
                            <td class="text-end">{{ number_format((float) $l->qty * (float) $l->unit_price, 2) }}</td>
                            <td>{{ $l->ship_on ? showDateTime($l->ship_on, 'd M Y') : '—' }}</td>
                            @if ($seesFactory)<td>{{ $l->factory ?: '—' }}</td>@endif
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">@lang('No lines yet.')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header py-2"><strong class="small">@lang('Time & Action Plan')</strong></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>@lang('Task')</th><th>@lang('Planned')</th><th>@lang('Done')</th></tr></thead>
                        <tbody>
                            @forelse ($tasks as $t)
                                @php $late = ! $t->actual_on && $t->planned_on && $t->planned_on < now()->toDateString(); @endphp
                                <tr>
                                    <td>{{ $t->name }}</td>
                                    <td class="{{ $late ? 'text-danger' : '' }}">{{ $t->planned_on ? showDateTime($t->planned_on, 'd M Y') : '—' }}</td>
                                    <td>{!! $t->actual_on ? '<i class="bi bi-check-circle text-success"></i> ' . e(showDateTime($t->actual_on, 'd M Y')) : ($late ? '<span class="text-danger small">' . e(__('Late')) . '</span>' : '—') !!}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">@lang('No plan shared yet.')</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card mb-3">
                <div class="card-header py-2"><strong class="small">@lang('Deliveries')</strong></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>@lang('Delivery')</th><th>@lang('Ex-factory')</th><th>@lang('ETD')</th><th class="text-end">@lang('Qty (pcs)')</th></tr></thead>
                        <tbody>
                            @forelse ($deliveries as $d)
                                <tr>
                                    <td>{{ $d->delivery_no }}</td>
                                    <td>{{ $d->ex_factory_on ? showDateTime($d->ex_factory_on, 'd M Y') : '—' }}</td>
                                    <td>{{ $d->etd ? showDateTime($d->etd, 'd M Y') : '—' }}</td>
                                    <td class="text-end">{{ number_format((float) $d->qty) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">@lang('One delivery, on the ship dates above.')</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header py-2"><strong class="small">@lang('Shipments')</strong></div>
                <ul class="list-group list-group-flush small">
                    @forelse ($shipments as $s)
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="{{ route('user.buyer.shipment', $s->id) }}">{{ $s->code }}</a>
                            <span>@lang('ETD') {{ $s->etd ? showDateTime($s->etd, 'd M Y') : '—' }} @include('user.portal.status', ['value' => $s->stage])</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">@lang('Not shipped yet.')</li>
                    @endforelse
                </ul>
            </div>
            <div class="card mb-3">
                <div class="card-header py-2"><strong class="small">@lang('Quality Inspections')</strong></div>
                <ul class="list-group list-group-flush small">
                    @forelse ($inspections as $i)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ $i->code }} · {{ __(ucfirst(str_replace('_', ' ', $i->type))) }} · {{ showDateTime($i->inspected_on, 'd M Y') }}</span>
                            @include('user.portal.status', ['value' => $i->result])
                        </li>
                    @empty
                        <li class="list-group-item text-muted">@lang('No inspection finished yet.')</li>
                    @endforelse
                </ul>
            </div>
            <div class="card">
                <div class="card-header py-2"><strong class="small">@lang('Files')</strong></div>
                <div class="card-body py-2">@include('user.portal.files', ['files' => $files])</div>
            </div>
        </div>
    </div>
@endsection
