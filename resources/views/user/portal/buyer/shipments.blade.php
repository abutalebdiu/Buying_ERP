@extends('user.layouts.app')
@section('content')
    <h5 class="mb-3">@lang('Shipments')</h5>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>@lang('Shipment')</th>
                        <th>@lang('Mode')</th>
                        <th>@lang('From → To')</th>
                        <th>@lang('Vessel / Flight')</th>
                        <th>@lang('ETD')</th>
                        <th>@lang('ETA')</th>
                        <th>@lang('B/L No')</th>
                        <th>@lang('Status')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shipments as $s)
                        <tr>
                            <td><a href="{{ route('user.buyer.shipment', $s->id) }}">{{ $s->code }}</a></td>
                            <td>{{ __(ucfirst((string) $s->ship_mode)) }}</td>
                            <td>{{ $ports[$s->loading_port_id ?? ''] ?? '—' }} → {{ $ports[$s->discharge_port_id ?? ''] ?? ($s->destination ?: '—') }}</td>
                            <td>{{ trim($s->vessel . ' ' . $s->voyage) ?: '—' }}</td>
                            <td>{{ $s->etd ? showDateTime($s->etd, 'd M Y') : '—' }}</td>
                            <td>{{ $s->eta ? showDateTime($s->eta, 'd M Y') : '—' }}</td>
                            <td>{{ $s->bl_no ?: '—' }}</td>
                            <td>@include('user.portal.status', ['value' => $s->stage])</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">@lang('No shipments yet.')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($shipments->hasPages())<div class="card-footer">{{ $shipments->links() }}</div>@endif
    </div>
@endsection
