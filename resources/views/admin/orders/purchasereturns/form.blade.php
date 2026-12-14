@extends('admin.layouts.app', ['title' => $purchasereturn->exists ? 'Edit Purchase Return' : 'Add New Purchase Return'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $others = $purchase->purchasereturn->where('id', '!=', $purchasereturn->id);
        $otherIds = $others->pluck('id')->all();
        $summary = [
            'subTotal' => (float) $purchase->sub_total,
            'discount' => (float) $purchase->discount,
            'ait' => (float) $purchase->ait,
            'vat' => (float) $purchase->vat,
            'otherDiscount' => (float) $others->sum('discount_amount'),
            'otherAit' => (float) $others->sum('ait_amount'),
            'otherVat' => (float) $others->sum('vat_amount'),
            // Not after a failed save: those boxes hold what was just typed.
            'editing' => $purchasereturn->exists && !old('_token'),
        ];
    @endphp

    <form action="{{ $purchasereturn->exists ? route('admin.purchasereturn.update', $purchasereturn->id) : route('admin.purchasereturn.store') }}"
        method="POST" id="returnForm">
        @csrf
        @if ($purchasereturn->exists)
            @method('PUT')
        @endif
        <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">

        @include('admin.orders.documents.errors')

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">{{ $purchasereturn->exists ? __('Edit Purchase Return') : __('Purchase Return') }} — {{ $purchase->pid }}</h5></div></div>
                <a href="{{ route('admin.purchasereturn.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-list"></i> @lang('Purchase Return List')
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Supplier')</small>
                        {{ $purchase->supplier?->company_name ?: $purchase->supplier?->name }}
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Purchase Date')</small>{{ $purchase->date }}
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Purchase Total / Due')</small>
                        {{ number_format($purchase->totalamount, 2) }} / {{ number_format($purchase->order_due, 2) }}
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>@lang('Product')</th>
                                <th class="text-end">@lang('Price')</th>
                                <th class="text-end">@lang('Bought')</th>
                                <th class="text-end">@lang('Can Return')</th>
                                <th style="width:140px">@lang('Return QTY')</th>
                                <th class="text-end" style="width:160px">@lang('Return Value')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($purchase->purchasedetail as $detail)
                                @php
                                    $lines = $detail->returndetails;
                                    $available = round($detail->qty - $lines->whereIn('purchase_return_id', $otherIds)->sum('qty'), 3);
                                    $current = $purchasereturn->exists ? (float) $lines->where('purchase_return_id', $purchasereturn->id)->sum('qty') : 0;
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
                            <div class="row g-2 align-items-center mb-2">
                                <label class="col-6 col-form-label" for="{{ $key }}_amount">{{ __($label) }}</label>
                                <div class="col-6">
                                    {{-- Blank means "work it out"; typing in the box keeps your figure. --}}
                                    <input type="number" step="0.01" min="0" id="{{ $key }}_amount" name="{{ $key }}_amount"
                                        class="form-control text-end"
                                        value="{{ old($key . '_amount', $purchasereturn->exists ? $purchasereturn->{$key . '_amount'} : null) }}">
                                </div>
                            </div>
                        @endforeach
                        <div class="row g-2 align-items-center mb-2">
                            <label class="col-6 col-form-label" for="transport_amount">@lang('Add: Transport Refunded')</label>
                            <div class="col-6">
                                <input type="number" step="0.01" min="0" id="transport_amount" name="transport_amount"
                                    class="form-control text-end"
                                    value="{{ old('transport_amount', $purchasereturn->exists ? $purchasereturn->transport_amount : 0) }}">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between border-top pt-2 fs-5">
                            <strong>@lang('Return Amount')</strong><strong id="returnTotal">0.00</strong>
                        </div>
                        <small class="text-muted">
                            @lang('Discount, AIT and VAT follow the purchase in proportion. Clear a box to recalculate it.')
                        </small>
                    </div>
                </div>
            </div>
        </div>

        @include('admin.orders.documents.actions', ['back' => route('admin.purchase.show', $purchase->id)])
    </form>
    </div>
@endsection

@push('script')
    <script>
        // Mirrors App\Lib\PurchaseReturnValue; the server recalculates on save.
        (function () {
            'use strict';

            var purchase = @json($summary);
            var form = document.getElementById('returnForm');
            var transport = document.getElementById('transport_amount');
            var keys = ['discount', 'ait', 'vat'];

            function round(v) { return Math.round((v + Number.EPSILON) * 100) / 100; }
            function money(v) { return v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

            // A box holds an automatic figure until somebody types in it.
            keys.forEach(function (key) {
                var box = document.getElementById(key + '_amount');
                box.dataset.auto = box.value === '' ? '1' : '';
                box.dataset.saved = purchase.editing && box.value !== '' ? '1' : '';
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
                var ratio = purchase.subTotal > 0 ? gross / purchase.subTotal : 0;
                var figures = {};

                keys.forEach(function (key) {
                    var box = document.getElementById(key + '_amount');
                    var other = purchase['other' + key.charAt(0).toUpperCase() + key.slice(1)];
                    var auto = round(completes ? Math.max(0, purchase[key] - other) : purchase[key] * ratio);

                    if (box.dataset.auto && document.activeElement !== box) box.value = auto.toFixed(2);
                    figures[key] = parseFloat(box.value) || 0;
                });

                var total = gross - figures.discount + figures.ait + figures.vat + (parseFloat(transport.value) || 0);

                document.getElementById('gross').textContent = money(round(gross));
                document.getElementById('returnTotal').textContent = money(round(total));
            }

            form.addEventListener('input', function (e) {
                if (e.target === transport) refresh();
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
