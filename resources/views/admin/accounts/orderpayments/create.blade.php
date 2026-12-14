@extends('admin.layouts.app', ['title' => 'Receive Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{--
        One screen for every way a customer settles an invoice: in full, with VAT
        and/or AIT withheld at source, from advance, or any mix of these in part.
        The browser fills the boxes; OrderPaymentController checks every figure.
    --}}
    @php
        $balance = (float) optional($order->customer)->customeradvancebalance($order->customer_id);
        $due = $summary['due'];
        $data = [
            'due' => $due,
            'vat' => $summary['vat_remaining'],
            'ait' => $summary['ait_remaining'],
            'advance' => max(0, round($balance, 2)),
        ];
        $money = fn ($v) => number_format($v, 2);
    @endphp

    <form action="{{ route('admin.orderpayment.store') }}" method="POST" id="receiveForm">
        @csrf
        <input type="hidden" name="order_id" value="{{ $order->id }}">

        @include('admin.orders.documents.errors')

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-cash-coin"></i></span><div><h5 class="erp-title">@lang('Receive Payment') — {{ $order->invoice_no ?: $order->oid }}</h5></div></div>
                <a href="{{ route('admin.order.show', $order->id) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-eye"></i> @lang('Order Detail')
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-5">
                        <h6 class="border-bottom pb-2">{{ $order->customer?->company_name ?: $order->customer?->name }}</h6>
                        <table class="table table-sm mb-0 bill">
                            <tr><td>@lang('Base Amount')</td><td>{{ $money($summary['base']) }}</td></tr>
                            <tr><td>@lang('Add: AIT')</td><td>{{ $money($summary['ait']) }}</td></tr>
                            <tr><td>@lang('Add: VAT')</td><td>{{ $money($summary['vat']) }}</td></tr>
                            <tr class="fw-bold"><td>@lang('Bill Total')</td><td>{{ $money($summary['total']) }}</td></tr>
                            @if ($summary['returned'] > 0)
                                <tr><td>@lang('Less: Return')</td><td>{{ $money($summary['returned']) }}</td></tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-lg-4">
                        <h6 class="border-bottom pb-2">@lang('Already Settled')</h6>
                        <table class="table table-sm mb-0 bill">
                            <tr><td>@lang('Cash / Bank')</td><td>{{ $money($summary['cash']) }}</td></tr>
                            <tr><td>@lang('Advance Adjusted')</td><td>{{ $money($summary['advance']) }}</td></tr>
                            <tr><td>@lang('VAT Deducted')</td><td>{{ $money($summary['vat_cut']) }}</td></tr>
                            <tr><td>@lang('AIT Deducted')</td><td>{{ $money($summary['ait_cut']) }}</td></tr>
                            <tr><td>@lang('Other Less')</td><td>{{ $money($summary['other']) }}</td></tr>
                            @if ($summary['adjusted'] > 0)
                                <tr><td>@lang('Due Payment / Settlement')</td><td>{{ $money($summary['adjusted']) }}</td></tr>
                            @endif
                            @if ($summary['refunded'] > 0)
                                <tr><td>@lang('Refunded to Customer')</td><td>{{ $money($summary['refunded']) }}</td></tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-lg-3">
                        <div class="due-box text-center">
                            <small class="d-block">@lang('Due Amount')</small>
                            <div class="display-6 fw-bold {{ $due > 0 ? 'text-danger' : 'text-success' }}">{{ $money($due) }}</div>
                            <small class="d-block text-muted">@lang('Advance available'): <strong>{{ $money($data['advance']) }}</strong></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($due <= 0)
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> @lang('This order is fully settled. There is nothing to receive.')
            </div>
        @else
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('1. How is the customer paying?')</h6></div>
                <div class="card-body">
                    <div class="row g-2">
                        @php
                            $scenarios = [
                                'full' => ['Full Bill', 'Nothing deducted', false, false],
                                'both' => ['VAT & AIT Deducted', 'Pays the base amount', true, true],
                                'ait' => ['Only AIT Deducted', 'Pays base + VAT', false, true],
                                'vat' => ['Only VAT Deducted', 'Pays base + AIT', true, false],
                            ];
                        @endphp
                        @foreach ($scenarios as $key => [$title, $hint, $cutVat, $cutAit])
                            @php
                                $cash = max(0, $due - ($cutVat ? $data['vat'] : 0) - ($cutAit ? $data['ait'] : 0));
                                $disabled = ($cutVat && $data['vat'] <= 0) || ($cutAit && $data['ait'] <= 0);
                            @endphp
                            <div class="col-6 col-lg-3">
                                <input type="radio" class="btn-check" name="scenario" id="scenario-{{ $key }}" value="{{ $key }}"
                                    data-scenario data-vat="{{ $cutVat ? 1 : 0 }}" data-ait="{{ $cutAit ? 1 : 0 }}"
                                    @checked(old('scenario', 'full') === $key) @disabled($disabled)>
                                <label class="btn btn-outline-primary w-100 h-100 d-flex flex-column align-items-start text-start p-3" for="scenario-{{ $key }}">
                                    <strong class="d-block">{{ __($title) }}</strong>
                                    <small class="d-block">{{ __($hint) }}</small>
                                    <span class="d-block fs-5 fw-bold mt-1">{{ $money($cash) }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <small class="text-muted d-block mt-2">
                        @lang('The figures fill in below and can be changed. For a part payment, type the amount received: the deducted tax follows in proportion.')
                    </small>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('2. Amounts')</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="amount">@lang('Amount Received') <small class="text-muted">(@lang('cash / bank'))</small></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-cash"></i></span>
                                <input type="number" step="0.01" min="0" class="form-control form-control-lg" name="amount" id="amount"
                                    value="{{ old('amount') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="advance_amount">@lang('Adjust From Advance')</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-wallet2"></i></span>
                                <input type="number" step="0.01" min="0" max="{{ min($data['advance'], $due) }}" class="form-control form-control-lg"
                                    name="advance_amount" id="advance_amount" value="{{ old('advance_amount', 0) }}" @readonly($data['advance'] <= 0)>
                                <button type="button" class="btn btn-outline-secondary" id="useAdvance" @disabled($data['advance'] <= 0)>@lang('Use')</button>
                            </div>
                            <small class="text-muted">
                                {{ $data['advance'] > 0 ? __('Available') . ': ' . $money($data['advance']) : __('No advance available') }}
                            </small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="other_less_amount">@lang('Other Less')</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-dash-circle"></i></span>
                                <input type="number" step="0.01" min="0" class="form-control form-control-lg" name="other_less_amount"
                                    id="other_less_amount" value="{{ old('other_less_amount', 0) }}">
                            </div>
                            <small class="text-muted">@lang('Rounding, bank charge or agreed discount')</small>
                        </div>

                        @foreach (['vat' => 'VAT', 'ait' => 'AIT'] as $tax => $label)
                            <div class="col-md-3">
                                <label class="form-label" for="{{ $tax }}_deducted_amount">{{ __($label . ' Deducted') }}</label>
                                <input type="number" step="0.01" min="0" max="{{ $data[$tax] }}" class="form-control"
                                    name="{{ $tax }}_deducted_amount" id="{{ $tax }}_deducted_amount"
                                    value="{{ old($tax . '_deducted_amount', 0) }}" @readonly($data[$tax] <= 0)>
                                <small class="text-muted">@lang('Up to') {{ $money($data[$tax]) }}</small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="{{ $tax }}_challan_no">
                                    {{ $tax === 'vat' ? __('VAT Challan / Mushak 6.6 No') : __('AIT Challan No') }}
                                </label>
                                <input type="text" class="form-control" name="{{ $tax }}_challan_no" id="{{ $tax }}_challan_no"
                                    maxlength="100" value="{{ old($tax . '_challan_no') }}" placeholder="@lang('Can be added later')">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('3. Where did the money go?')</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        <x-method-account-fields :required="false" />
                        <x-form-field label="Payment Date" name="date" width="col-md-6" required>
                            <input type="date" class="form-control" name="date" id="date" value="{{ old('date', date('Y-m-d')) }}" required>
                        </x-form-field>
                        <x-form-field label="Note" name="note" width="col-md-6">
                            <input type="text" class="form-control" name="note" id="note" maxlength="1000" value="{{ old('note') }}"
                                placeholder="@lang('Cheque number, reference…')">
                        </x-form-field>
                    </div>
                </div>
            </div>

            <div class="card border-primary">
                <div class="card-body">
                    <div class="row g-3 align-items-center">
                        <div class="col-lg-8">
                            <div class="d-flex flex-wrap gap-4">
                                <div><small class="text-muted d-block">@lang('This payment settles')</small><strong class="fs-4" id="settles">0.00</strong></div>
                                <div><small class="text-muted d-block">@lang('Due after this')</small><strong class="fs-4" id="after">0.00</strong></div>
                                <div><small class="text-muted d-block">@lang('Status becomes')</small><span class="badge fs-6" id="statusAfter">—</span></div>
                            </div>
                            <small class="d-block mt-2" id="breakdown"></small>
                            <small class="d-block text-danger" id="problem" role="alert"></small>
                        </div>
                        <div class="col-lg-4 text-lg-end card-footer bg-transparent border-0 p-0">
                            <button type="submit" class="btn btn-primary btn-lg px-5" id="saveButton">
                                <i class="bi bi-check2"></i> @lang('Save Payment')
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </form>
    </div>
@endsection

@push('style')
    <style>
        .bill td:last-child { text-align: right; }
        .due-box { border: 1px dashed var(--border, #ccc); border-radius: 10px; padding: 1rem; height: 100%; }
        .btn-check:checked + label small { color: inherit; }
    </style>
@endpush

@if ($due > 0)
    @push('script')
        <script>
            (function () {
                'use strict';

                var bill = @json($data);
                var form = document.getElementById('receiveForm');
                var el = function (id) { return document.getElementById(id); };
                var boxes = { cash: el('amount'), advance: el('advance_amount'), vat: el('vat_deducted_amount'), ait: el('ait_deducted_amount'), other: el('other_less_amount') };
                // Tax boxes follow the cash until somebody types in them.
                var typedTax = {{ old('order_id') ? 'true' : 'false' }};

                function num(box) { var v = parseFloat(box.value); return isNaN(v) ? 0 : v; }
                function round(v) { return Math.round((v + Number.EPSILON) * 100) / 100; }
                function money(v) { return v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

                function chosen() {
                    var radio = form.querySelector('[data-scenario]:checked');
                    return { vat: radio && radio.dataset.vat === '1', ait: radio && radio.dataset.ait === '1' };
                }

                // What this scenario expects if everything still due is settled now.
                function expected() {
                    var s = chosen();
                    var vat = s.vat ? bill.vat : 0, ait = s.ait ? bill.ait : 0;
                    return { vat: vat, ait: ait, cash: Math.max(0, round(bill.due - vat - ait - num(boxes.advance) - num(boxes.other))) };
                }

                function fill() {
                    var e = expected();
                    typedTax = false;
                    boxes.vat.value = e.vat.toFixed(2);
                    boxes.ait.value = e.ait.toFixed(2);
                    boxes.cash.value = e.cash.toFixed(2);
                    refresh();
                }

                function proportion() {
                    if (typedTax) return;
                    var e = expected();
                    var ratio = e.cash > 0 ? Math.min(1, num(boxes.cash) / e.cash) : 1;
                    boxes.vat.value = round(e.vat * ratio).toFixed(2);
                    boxes.ait.value = round(e.ait * ratio).toFixed(2);
                }

                function refresh() {
                    var cash = num(boxes.cash), advance = num(boxes.advance), vat = num(boxes.vat), ait = num(boxes.ait), other = num(boxes.other);
                    var settles = round(cash + advance + vat + ait + other);
                    var after = round(bill.due - settles);
                    var problem = '';

                    if (advance > bill.advance + 0.009) problem = @json(__('Advance is more than what is available.'));
                    else if (vat > bill.vat + 0.009) problem = @json(__('VAT deducted is more than the VAT left on this bill.'));
                    else if (ait > bill.ait + 0.009) problem = @json(__('AIT deducted is more than the AIT left on this bill.'));
                    else if (after < -0.009) problem = @json(__('This is more than the due. Record extra money as a customer advance.'));

                    el('settles').textContent = money(settles);
                    el('after').textContent = money(Math.max(0, after));
                    el('after').className = 'fs-4 ' + (after > 0.009 ? 'text-danger' : 'text-success');

                    var status = el('statusAfter');
                    var paid = after <= 0.009;
                    status.textContent = (problem || settles <= 0) ? '—' : (paid ? @json(__('Paid')) : @json(__('Partial')));
                    status.className = 'badge fs-6 ' + ((problem || settles <= 0) ? 'bg-secondary' : (paid ? 'bg-success' : 'bg-warning text-dark'));

                    el('breakdown').textContent = [
                        [@json(__('Cash / Bank')), cash], [@json(__('Advance')), advance], ['VAT', vat], ['AIT', ait], [@json(__('Other')), other]
                    ].filter(function (p) { return p[1] > 0; }).map(function (p) { return p[0] + ' ' + money(p[1]); }).join('  +  ');

                    el('problem').textContent = problem;
                    el('saveButton').disabled = !!problem || settles <= 0;

                    // An account is only needed when money actually arrives.
                    ['payment_method_id', 'account_id'].forEach(function (id) {
                        if (el(id)) el(id).required = cash > 0;
                    });
                }

                form.querySelectorAll('[data-scenario]').forEach(function (radio) { radio.addEventListener('change', fill); });
                boxes.cash.addEventListener('input', function () { proportion(); refresh(); });
                [boxes.vat, boxes.ait].forEach(function (box) { box.addEventListener('input', function () { typedTax = true; refresh(); }); });
                [boxes.advance, boxes.other].forEach(function (box) {
                    box.addEventListener('input', function () {
                        var e = expected();
                        boxes.cash.value = e.cash.toFixed(2);
                        proportion();
                        refresh();
                    });
                });

                el('useAdvance').addEventListener('click', function () {
                    var s = chosen();
                    var room = bill.due - (s.vat ? bill.vat : 0) - (s.ait ? bill.ait : 0) - num(boxes.other);
                    boxes.advance.value = Math.max(0, round(Math.min(bill.advance, room))).toFixed(2);
                    fill();
                });

                form.addEventListener('submit', function () { el('saveButton').disabled = true; });
                window.addEventListener('pageshow', refresh);

                if ({{ old('order_id') ? 'false' : 'true' }}) fill(); else refresh();
            })();
        </script>
    @endpush
@endif
