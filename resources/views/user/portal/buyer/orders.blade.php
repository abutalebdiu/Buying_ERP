@extends('user.layouts.app')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">@lang('My Orders')</h5>
        <form method="GET" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm" aria-label="@lang('Status')">
                <option value="">@lang('All')</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>@lang($s)</option>
                @endforeach
            </select>
            <input type="text" name="search" class="form-control form-control-sm" maxlength="60"
                   placeholder="@lang('Order no or PO no')" value="{{ request('search') }}">
            <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>@lang('Order No')</th>
                        <th>@lang('Your PO')</th>
                        <th>@lang('Status')</th>
                        <th class="text-end">@lang('Qty (pcs)')</th>
                        <th class="text-end">@lang('Value')</th>
                        <th>@lang('First Ship Date')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $o)
                        @php $t = $qty[$o->id] ?? null; @endphp
                        <tr>
                            <td><a href="{{ route('user.buyer.order', $o->id) }}">{{ $o->oid }}</a></td>
                            <td>{{ $o->po_number ?: '—' }}</td>
                            <td>@include('user.portal.status', ['value' => $o->order_status, 'label' => $o->order_status])</td>
                            <td class="text-end">{{ number_format((float) ($t->q ?? 0)) }}</td>
                            <td class="text-end">{{ $currencies[$o->currency_id ?? ''] ?? '' }} {{ number_format((float) ($t->v ?? 0), 2) }}</td>
                            <td>{{ $t && $t->first_ship ? showDateTime($t->first_ship, 'd M Y') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">@lang('No orders yet.')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="card-footer">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
