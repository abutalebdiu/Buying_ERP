@extends('user.layouts.app')
@section('content')
    <h5 class="mb-3">@lang('Invoices')</h5>

    <div class="card mb-3">
        <div class="card-header py-2"><strong class="small">@lang('Commercial Invoices')</strong></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>@lang('Invoice')</th><th>@lang('Date')</th><th>@lang('Shipment')</th><th class="text-end">@lang('Amount')</th><th></th></tr></thead>
                <tbody>
                    @forelse ($cis as $c)
                        <tr>
                            <td>{{ $c->code }}</td>
                            <td>{{ showDateTime($c->ci_date, 'd M Y') }}</td>
                            <td>@if ($c->shipment_id)<a href="{{ route('user.buyer.shipment', $c->shipment_id) }}">{{ $c->shipment }}</a>@endif</td>
                            <td class="text-end">{{ $c->currency }} {{ number_format((float) $c->total, 2) }}</td>
                            <td class="text-end">
                                @if ($c->shipment_id)
                                    <a href="{{ route('user.buyer.ci.print', $c->id) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer"></i></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">@lang('No invoices yet.')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header py-2"><strong class="small">@lang('Commission Invoices')</strong></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>@lang('Invoice')</th><th>@lang('Order')</th><th>@lang('Date')</th><th>@lang('Due Date')</th><th class="text-end">@lang('Amount')</th><th class="text-end">@lang('Paid')</th><th class="text-end">@lang('Still Open')</th></tr></thead>
                <tbody>
                    @forelse ($commission as $c)
                        @php $open = round((float) $c->amount - (float) $c->received_amount, 2); @endphp
                        <tr>
                            <td>{{ $c->code }}</td>
                            <td>{{ $c->oid ?: '—' }}</td>
                            <td>{{ showDateTime($c->invoice_on, 'd M Y') }}</td>
                            <td class="{{ $open > 0 && $c->due_on && $c->due_on < now()->toDateString() ? 'text-danger' : '' }}">{{ $c->due_on ? showDateTime($c->due_on, 'd M Y') : '—' }}</td>
                            <td class="text-end">{{ $c->currency }} {{ number_format((float) $c->amount, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $c->received_amount, 2) }}</td>
                            <td class="text-end {{ $open > 0 ? 'fw-bold' : 'text-success' }}">{{ number_format($open, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">@lang('No commission invoices.')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
