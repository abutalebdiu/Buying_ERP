@extends('admin.layouts.app', ['title' => 'Order Board'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $tones = ['Draft' => 'secondary', 'Confirmed' => 'primary', 'In production' => 'info', 'Shipped' => 'success', 'Closed' => 'dark', 'Cancelled' => 'danger'];
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-kanban"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Order Board')</h5>
                        <div class="erp-sub">@lang('Every order with its merchandising state: terms, deliveries, T&A and commission.')</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @include('admin.board.partials.views', ['code' => 'ordermerch.index'])
                    @if (adminCan('admin.ordermerch.create'))
                        <a href="{{ route('admin.ordermerch.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> @lang('New Order')</a>
                    @endif
                </div>
            </div>
            <div class="card-body border-bottom">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="search">@lang('Search')</label>
                        <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="@lang('Order no, PO or invoice')" maxlength="100">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="customer_id">@lang('Buyer')</label>
                        <select name="customer_id" id="customer_id" class="form-select form-select-sm">
                            <option value="">@lang('All buyers')</option>
                            @foreach ($buyers as $b)
                                <option value="{{ $b->id }}" @selected((string) request('customer_id') === (string) $b->id)>{{ collect([$b->code, $b->company_name])->filter()->implode(' - ') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="order_status">@lang('Status')</label>
                        <select name="order_status" id="order_status" class="form-select form-select-sm">
                            <option value="">@lang('All statuses')</option>
                            @foreach (array_keys($tones) as $s)
                                <option value="{{ $s }}" @selected(request('order_status') === $s)>{{ __($s) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-flex gap-2">
                        <button class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel"></i> @lang('Filter')</button>
                        <a href="{{ route('admin.ordermerch.index') }}" class="btn btn-outline-secondary btn-sm" title="@lang('Clear')"><i class="bi bi-x-lg"></i></a>
                    </div>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr>
                            <th>@lang('Order')</th><th>@lang('Buyer')</th><th class="text-end">@lang('Qty')</th>
                            <th class="text-end">@lang('Value')</th><th class="text-end">@lang('Commission')</th><th>@lang('Ex-Factory')</th><th>@lang('T&A')</th><th>@lang('Status')</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($orders as $o)
                            @php $st = $o->order_status ?: 'Draft'; $cur = $currencies[$o->currency_id ?? ''] ?? ''; $agency = ($o->business_model ?: 'agency') === 'agency'; @endphp
                            <tr>
                                <td><div class="fw-semibold text-nowrap"><a href="{{ route('admin.ordermerch.show', $o->id) }}">{{ $o->oid ?: __('Order') . ' #' . $o->id }}</a> <span class="badge bg-light text-dark border fw-normal">{{ $agency ? __('Agency') : __('Direct') }}</span></div><small class="text-muted">{{ $o->po_number ? __('PO') . ' ' . $o->po_number : ($o->date ? \Illuminate\Support\Carbon::parse($o->date)->format('d M Y') : '') }}</small></td>
                                <td class="text-start"><div class="fw-semibold">{{ $o->customer?->code ?: '-' }}</div><small class="text-muted d-inline-block text-truncate" style="max-width: 220px">{{ $o->customer?->company_name }}</small></td>
                                <td class="text-end">{{ $qty($o->qty_total) }}</td>
                                <td class="text-end">{{ number_format((float) $o->sub_total, 2) }} <small class="text-muted">{{ $cur }}</small></td>
                                <td class="text-end">{{ $agency ? number_format((float) $o->commission_total, 2) : '-' }}</td>
                                <td>{{ $o->next_ex_factory ? \Illuminate\Support\Carbon::parse($o->next_ex_factory)->format('d M Y') : '-' }}</td>
                                <td>@if ($o->late_tasks) <span class="badge bg-danger">{{ $o->late_tasks }} @lang('late')</span> @else <span class="text-muted">-</span> @endif</td>
                                <td><span class="badge bg-{{ $tones[$st] ?? 'secondary' }}">{{ __($st) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-5">@lang('No orders found.')</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($orders->hasPages())
                <div class="card-footer">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
@endsection
