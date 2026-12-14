@extends('user.layouts.app', ['title' => 'My Orders'])
@section('content')

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('user.orders') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="start_date">@lang('From')</label>
                    <input id="start_date" type="date" name="start_date" class="form-control form-control-sm"
                           value="{{ request('start_date') }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="end_date">@lang('To')</label>
                    <input id="end_date" type="date" name="end_date" class="form-control form-control-sm"
                           value="{{ request('end_date') }}">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small mb-1" for="status">@lang('Status')</label>
                    <select id="status" name="status" class="form-select form-select-sm">
                        <option value="">@lang('All')</option>
                        @foreach (['Paid', 'Partial', 'Unpaid'] as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>@lang($s)</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="@lang('Order no')" value="{{ request('search') }}">
                    <button class="btn btn-primary btn-sm">@lang('Search')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>@lang('Order No')</th>
                        <th>@lang('Date')</th>
                        <th class="text-end">@lang('Amount')</th>
                        <th class="text-end">@lang('Paid')</th>
                        <th class="text-end">@lang('Due')</th>
                        <th>@lang('Status')</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $o)
                        <tr>
                            <td>{{ $o->oid ?: $o->invoice_no }}</td>
                            <td>{{ $o->date }}</td>
                            <td class="text-end">{{ number_format($o->net_amount, 2) }}</td>
                            <td class="text-end">{{ number_format($o->paid_amount, 2) }}</td>
                            <td class="text-end">{{ number_format($o->net_amount - $o->paid_amount, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $o->payment_status === 'Paid' ? 'success' : ($o->payment_status === 'Partial' ? 'warning' : 'danger') }}">
                                    {{ $o->payment_status }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('user.order.show', $o->id) }}" class="btn btn-sm btn-outline-primary">
                                    @lang('View')
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">@lang('No orders found.')</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
