@extends('user.layouts.app')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <a href="{{ route('user.buyer.shipments') }}" class="small"><i class="bi bi-arrow-left"></i> @lang('Shipments')</a>
            <h5 class="mb-0 mt-1">@lang('Shipment') {{ $shipment->code }}</h5>
            <div class="text-muted small">{{ $ports[$shipment->loading_port_id ?? ''] ?? '—' }} → {{ $ports[$shipment->discharge_port_id ?? ''] ?? ($shipment->destination ?: '—') }}</div>
        </div>
        @include('user.portal.status', ['value' => $shipment->stage])
    </div>

    <div class="row g-3 mb-3">
        @foreach ([['ETD', $shipment->etd], ['ETA', $shipment->eta], ['B/L Date', $shipment->bl_date]] as [$k, $v])
            <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
                <small class="text-muted d-block">@lang($k)</small><strong>{{ $v ? showDateTime($v, 'd M Y') : '—' }}</strong>
            </div></div></div>
        @endforeach
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-muted d-block">@lang('B/L No')</small><strong>{{ $shipment->bl_no ?: '—' }}</strong>
            <div class="small text-muted">{{ trim($shipment->vessel . ' ' . $shipment->voyage) }}</div>
        </div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card mb-3">
                <div class="card-header py-2"><strong class="small">@lang('Goods')</strong></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>@lang('Order')</th><th>@lang('Style')</th><th>@lang('Colour')</th><th class="text-end">@lang('Qty (pcs)')</th><th class="text-end">@lang('Cartons')</th></tr></thead>
                        <tbody>
                            @foreach ($lines as $l)
                                <tr>
                                    <td><a href="{{ route('user.buyer.order', $l->order_id) }}">{{ $l->oid }}</a> <span class="text-muted small">{{ $l->po_number }}</span></td>
                                    <td>{{ $l->style_no }}</td>
                                    <td>{{ $l->color ?: '—' }}</td>
                                    <td class="text-end">{{ number_format((float) $l->qty) }}</td>
                                    <td class="text-end">{{ number_format((float) $l->cartons) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card">
                <div class="card-header py-2"><strong class="small">@lang('Papers')</strong></div>
                <div class="card-body py-2">
                    @forelse ($cis as $ci)
                        <div class="d-flex justify-content-between small py-1">
                            <span>@lang('Commercial Invoice') {{ $ci->code }} · {{ showDateTime($ci->ci_date, 'd M Y') }}</span>
                            <a href="{{ route('user.buyer.ci.print', $ci->id) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer"></i> @lang('Open')</a>
                        </div>
                    @empty
                        <p class="text-muted small mb-1">@lang('The commercial invoice is not ready yet.')</p>
                    @endforelse
                    @foreach ($pls as $pl)
                        <div class="d-flex justify-content-between small py-1">
                            <span>@lang('Packing List') {{ $pl->code }} · {{ number_format((float) $pl->total_cartons) }} @lang('cartons')</span>
                            <a href="{{ route('user.buyer.pl.print', $pl->id) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer"></i> @lang('Open')</a>
                        </div>
                    @endforeach
                    <hr class="my-2">
                    @include('user.portal.files', ['files' => $files])
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="card">
                <div class="card-header py-2"><strong class="small">@lang('Tracking')</strong></div>
                <ul class="list-group list-group-flush small">
                    @forelse ($events as $e)
                        <li class="list-group-item">
                            <i class="bi bi-check-circle text-success"></i> <strong>{{ __($e->label) }}</strong>
                            <div class="text-muted">{{ showDateTime($e->at, 'd M Y h:i A') }} {{ $e->location ? '· ' . $e->location : '' }}</div>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">@lang('No tracking updates yet.')</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
