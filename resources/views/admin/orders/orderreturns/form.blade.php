@extends('admin.layouts.app', ['title' => $orderreturn->exists ? 'Edit Order Return' : 'Add New Order Return'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $others = $order->orderreturn->where('id', '!=', $orderreturn->id);
        $otherIds = $others->pluck('id')->all();
        $summary = [
            'subTotal' => (float) $order->sub_total,
            'discount' => (float) $order->discount_amount,
            'ait' => (float) $order->ait_amount,
            'vat' => (float) $order->vat_amount,
            'otherDiscount' => (float) $others->sum('discount_amount'),
            'otherAit' => (float) $others->sum('ait_amount'),
            'otherVat' => (float) $others->sum('vat_amount'),
            // Not after a failed save: those boxes hold what was just typed.
            'editing' => $orderreturn->exists && !old('_token'),
        ];
    @endphp

    <form action="{{ $orderreturn->exists ? route('admin.orderreturn.update', $orderreturn->id) : route('admin.orderreturn.store') }}"
        method="POST" id="returnForm">
        @csrf
        @if ($orderreturn->exists)
            @method('PUT')
        @endif
        <input type="hidden" name="order_id" value="{{ $order->id }}">

        @include('admin.orders.documents.errors')

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">{{ $orderreturn->exists ? __('Edit Order Return') : __('Order Return') }} — {{ $order->oid }}</h5></div></div>
                <a href="{{ route('admin.orderreturn.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-list"></i> @lang('Order Return List')
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Customer')</small>
                        {{ $order->customer?->company_name ?: $order->customer?->name }}
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Order Date')</small>{{ $order->date }}
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Order Total / Due')</small>
                        {{ number_format($order->totalamount, 2) }} / {{ number_format($order->order_due, 2) }}
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>@lang('Product')</th>
                                <th class="text-end">@lang('Price')</th>
                                <th class="text-end">@lang('Sold')</th>
                                <th class="text-end">@lang('Can Return')</th>
                                <th style="width:140px">@lang('Return QTY')</th>
                                <th class="text-end" style="width:160px">@lang('Return Value')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->orderdetail as $detail)
                                @php
                                    $lines = $detail->orderreturndetail;
                                    $available = round($detail->qty - $lines->whereIn('order_return_id', $otherIds)->sum('qty'), 3);
                                    $current = $orderreturn->exists ? (float) $lines->where('order_return_id', $orderreturn->id)->sum('qty') : 0;
                                @endphp
                                <tr class="return-row" data-price="{{ (float) $detail->price }}" data-available="{{ $available }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $detail->product?->name }}</td>
                                    <td class="text-end">{{ number_format($detail->price, 2) }}</td>
                                    <td class="text-end">{{ (float) $detail->qty }}</td>
                                    <td class="text-end">{{ $available }}</td>
                                    <td>
                                        <input type="number" step="any" min="0" max="{{ $available }}"
                                            name="qty[{{ $detail->id }}]" aria-label="@lang('Return QTY')"
                                            class="form-control return-qty @error('qty.' . $detail->id) is-invalid @enderror"
                                            value="{{ old('qty.' . $detail->id, $current ?: '') }}" @disabled($available <= 0)>
                                    </td>
                                    <td class="text-end return-amount">0.00</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="row">
                    <div class="col-lg-5 offset-lg-7">
                        <div class="d-flex justify-content-between mb-2">
                            <span>@lang('Value of Goods')</span><strong id="gross">0.00</strong>
                        </div>
                        @foreach (['discount' => 'Less: Discount', 'ait' => 'Add: AIT', 'vat' => 'Add: VAT'] as $key => $label)
                            @php
                                $typed = old($key . '_amount', $orderreturn->exists ? $orderreturn->{$key . '_amount'} : null);
                            @endphp
                            <div class="row g-2 align-items-center mb-2">
                                <label class="col-6 col-form-label" for="{{ $key }}_amount">{{ __($label) }}</label>
                                <div class="col-6">
                                    {{-- Blank means "work it out"; typing in the box keeps your figure. --}}
                                    <input type="number" step="0.01" min="0" id="{{ $key }}_amount" name="{{ $key }}_amount"
                                        class="form-control text-end return-charge" value="{{ $typed }}">
                                </div>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between border-top pt-2 fs-5">
                            <strong>@lang('Return Amount')</strong><strong id="returnTotal">0.00</strong>
                        </div>
                        <small class="text-muted">
                            @lang('Discount, AIT and VAT follow the order in proportion. Clear a box to recalculate it.')
                        </small>
                    </div>
                </div>
            </div>
        </div>

        @include('admin.orders.documents.actions', ['back' => route('admin.order.show', $order->id)])
    </form>
    </div>
@endsection

@push('script')
    <script>
        // Mirrors App\Lib\OrderReturnValue; the server recalculates on save.
        (function () {
            'use strict';

            var order = @json($summary);
            var form = document.getElementById('returnForm');
            var keys = ['discount', 'ait', 'vat'];

            function round(v) { return Math.round((v + Number.EPSILON) * 100) / 100; }
            function money(v) { return v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

            // A box holds an automatic figure until somebody types in it.
            keys.forEach(function (key) {
                var box = document.getElementById(key + '_amount');
                box.dataset.auto = box.value === '' ? '1' : '';
                box.dataset.saved = order.editing && box.value !== '' ? '1' : '';
                box.addEventListener('input', function () {
                    box.dataset.auto = box.value === '' ? '1' : '';
                    box.dataset.saved = '';
                    if (box.value !== '') refresh();
                });
                box.addEventListener('blur', refresh);
            });

            function refresh() {
                var gross = 0, left = 0;

                form.querySelectorAll('.return-row').forEach(function (row) {
                    var input = row.querySelector('.return-qty');
                    var qty = parseFloat(input.value) || 0;
                    var available = parseFloat(row.dataset.available) || 0;
                    var amount = round(qty * parseFloat(row.dataset.price));

                    input.classList.toggle('is-invalid', qty > available);
                    row.querySelector('.return-amount').textContent = money(amount);
                    gross += amount;
                    left += Math.max(0, available - qty);
                });

                var completes = left < 0.001 && gross > 0;
                var ratio = order.subTotal > 0 ? gross / order.subTotal : 0;
                var figures = {};

                keys.forEach(function (key) {
                    var box = document.getElementById(key + '_amount');
                    var other = order['other' + key.charAt(0).toUpperCase() + key.slice(1)];
                    var auto = round(completes ? Math.max(0, order[key] - other) : order[key] * ratio);

                    // A return can give back no more than the order still carries (OrderReturnValue enforces it).
                    box.max = Math.max(0, round(order[key] - other)).toFixed(2);

                    if (box.dataset.auto && document.activeElement !== box) box.value = auto.toFixed(2);
                    figures[key] = parseFloat(box.value) || 0;
                });

                document.getElementById('gross').textContent = money(round(gross));
                document.getElementById('returnTotal').textContent = money(round(gross - figures.discount + figures.ait + figures.vat));
            }

            form.addEventListener('input', function (e) {
                if (!e.target.classList.contains('return-qty')) return;

                // Saved figures belonged to the old quantities.
                keys.forEach(function (key) {
                    var box = document.getElementById(key + '_amount');
                    if (box.dataset.saved) { box.dataset.auto = '1'; box.dataset.saved = ''; }
                });
                refresh();
            });

            // Automatic figures are left for the server to work out.
            form.addEventListener('submit', function () {
                keys.forEach(function (key) {
                    var box = document.getElementById(key + '_amount');
                    if (box.dataset.auto) box.value = '';
                });
                document.getElementById('documentSubmit').disabled = true;
            });

            window.addEventListener('pageshow', function () {
                document.getElementById('documentSubmit').disabled = false;
                refresh();
            });

            refresh();
        })();
    </script>
@endpush
