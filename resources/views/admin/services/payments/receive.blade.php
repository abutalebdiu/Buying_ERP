@extends('admin.layouts.app', ['title' => 'Receive Service Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @include('admin.orders.documents.errors')

    <div class="row g-3">
        <div class="col-12 col-xl-5">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-receipt"></i></span><div><h5 class="erp-title">{{ $invoice->invoice_no }}</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-{{ ['Paid' => 'success', 'Partial' => 'warning text-dark'][$invoice->payment_status] ?? 'secondary' }}">
                            {{ __($invoice->payment_status) }}
                        </span>
                </div>
                </div>
                <div class="card-body">
                    <table class="table table-sm align-middle bill">
                        <tbody>
                            <tr>
                                <th>@lang('Customer')</th>
                                <td class="text-end">{{ $invoice->customer?->company_name ?: $invoice->customer?->name }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Date')</th>
                                <td class="text-end">
                                    {{ $invoice->date ? date('d M Y', strtotime($invoice->date)) : $invoice->created_at->format('d M Y') }}
                                </td>
                            </tr>
                            @if ($invoice->month)
                                <tr><th>@lang('For')</th><td class="text-end">{{ $invoice->month->name }} {{ $invoice->year?->name }}</td></tr>
                            @endif
                            <tr><th>@lang('Service charge')</th><td class="text-end">{{ $money($summary['base']) }}</td></tr>
                            @if ($summary['discount'] > 0)
                                <tr><th>@lang('Less discount')</th><td class="text-end">{{ $money($summary['discount']) }}</td></tr>
                            @endif
                            <tr><th>@lang('AIT')</th><td class="text-end">{{ $money($summary['ait']) }}</td></tr>
                            <tr><th>@lang('VAT')</th><td class="text-end">{{ $money($summary['vat']) }}</td></tr>
                            <tr class="table-active">
                                <th>@lang('Billed')</th>
                                <th class="text-end">{{ $money($summary['billed']) }}</th>
                            </tr>
                            <tr><th>@lang('Cash received')</th><td class="text-end">{{ $money($summary['cash']) }}</td></tr>
                            @foreach ([['VAT withheld', 'vat_cut'], ['AIT withheld', 'ait_cut'], ['Discount allowed', 'other']] as [$label, $key])
                                @if ($summary[$key] > 0)
                                    <tr><th>{{ __($label) }}</th><td class="text-end">{{ $money($summary[$key]) }}</td></tr>
                                @endif
                            @endforeach
                            <tr class="table-active">
                                <th>@lang('Still due')</th>
                                <th class="text-end fs-5 {{ $summary['due'] > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $money($summary['due']) }}
                                </th>
                            </tr>
                        </tbody>
                    </table>

                    <div class="progress" style="height:8px" role="progressbar"
                         aria-label="{{ __('Collected') }}" aria-valuenow="{{ $summary['percent'] }}"
                         aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-success" style="width: {{ $summary['percent'] }}%"></div>
                    </div>
                    <small class="text-muted">{{ $summary['percent'] }}% @lang('collected')</small>

                    @if ($invoice->note)
                        <p class="mt-3 mb-0 text-muted"><i class="bi bi-chat-left-text"></i> {{ $invoice->note }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-7">
            <form method="POST" action="{{ route('admin.serviceinvoicepayment.store') }}" id="receiveForm">
                @csrf
                <input type="hidden" name="service_invoice_id" value="{{ $invoice->id }}">
                <input type="hidden" name="from_bill" value="1">

                <div class="card">
                    <div class="card-header"><h6 class="mb-0"><i class="bi bi-cash-coin"></i> @lang('What is the customer paying?')</h6></div>
                    <div class="card-body">
                        @if ($summary['due'] <= 0)
                            <div class="alert alert-success mb-0">
                                <i class="bi bi-check-circle"></i> @lang('This bill is fully settled.')
                            </div>
                        @else
                            <div class="row g-2 mb-3">
                                @foreach ($scenarios as $key => $scenario)
                                    <div class="col-6 col-lg-3">
                                        <button type="button" class="btn btn-outline-primary w-100 h-100 py-2 js-scenario"
                                                data-cash="{{ $scenario['cash'] }}" data-vat="{{ $scenario['vat'] }}"
                                                data-ait="{{ $scenario['ait'] }}" title="{{ __($scenario['hint']) }}">
                                            <small class="d-block fw-semibold">{{ __($scenario['label']) }}</small>
                                            <small class="text-muted">{{ $money($scenario['cash']) }}</small>
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            <p class="small text-muted">
                                @lang('Pick how the customer is settling, then change anything that is different. Whatever they withhold settles the bill just as cash does — they are not left owing tax they have already paid on your behalf.')
                            </p>

                            <div class="row g-3">
                                <div class="col-6 col-md-4">
                                    <label class="form-label" for="date">@lang('Date') <span class="text-danger">*</span></label>
                                    <input type="date" name="date" id="date" class="form-control" required
                                           value="{{ old('date', date('Y-m-d')) }}">
                                </div>

                                <div class="col-6 col-md-4">
                                    <label class="form-label" for="amount">@lang('Cash received')</label>
                                    <input type="number" step="0.01" min="0" name="amount" id="amount"
                                           class="form-control text-end js-part" value="{{ old('amount', 0) }}">
                                </div>

                                <div class="col-12 col-md-4">
                                    <label class="form-label" for="other_less_amount">@lang('Discount allowed')</label>
                                    <input type="number" step="0.01" min="0" name="other_less_amount" id="other_less_amount"
                                           class="form-control text-end js-part" value="{{ old('other_less_amount', 0) }}">
                                </div>

                                @foreach ([['vat', 'VAT', $summary['vat_pending']], ['ait', 'AIT', $summary['ait_pending']]] as [$key, $label, $pending])
                                    <div class="col-6 col-md-3">
                                        <label class="form-label" for="{{ $key }}_deducted_amount">
                                            {{ __($label) }} @lang('withheld')
                                        </label>
                                        <input type="number" step="0.01" min="0" max="{{ $pending }}"
                                               name="{{ $key }}_deducted_amount" id="{{ $key }}_deducted_amount"
                                               class="form-control text-end js-part" value="{{ old($key . '_deducted_amount', 0) }}">
                                        <div class="form-text">@lang('up to') {{ $money($pending) }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label" for="{{ $key }}_challan_no">
                                            {{ __($label) }} @lang('challan no.')
                                        </label>
                                        <input type="text" maxlength="60" name="{{ $key }}_challan_no"
                                               id="{{ $key }}_challan_no" class="form-control"
                                               value="{{ old($key . '_challan_no') }}">
                                    </div>
                                @endforeach
                            </div>

                            <div id="bankBlock" class="row g-3 mt-0">
                                <x-method-account-fields />
                            </div>

                            <div class="row g-3 mt-0">
                                <div class="col-12">
                                    <label class="form-label" for="note">@lang('Note')</label>
                                    <input type="text" name="note" id="note" class="form-control" maxlength="1000"
                                           value="{{ old('note') }}">
                                </div>
                            </div>

                            <table class="table table-sm align-middle mt-3 totals">
                                <tbody>
                                    <tr><th>@lang('Settling now')</th><td class="text-end fw-bold" id="tSettling">0.00</td></tr>
                                    <tr><th>@lang('Left after this')</th><td class="text-end" id="tLeft">{{ $money($summary['due']) }}</td></tr>
                                </tbody>
                            </table>
                        @endif
                    </div>

                    @if ($summary['due'] > 0)
                        <div class="card-footer d-flex gap-2">
                            <a href="{{ route('admin.serviceinvoice.show', $invoice->id) }}" class="btn btn-outline-secondary">@lang('Cancel')</a>
                            <button type="submit" class="btn btn-primary" id="submitReceive">
                                <i class="bi bi-check-lg"></i> @lang('Receive')
                            </button>
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>
    </div>
@endsection

@push('style')
    <style>
        .bill th { font-weight: 500; }
        .totals th { font-weight: 500; }
    </style>
@endpush

@push('script')
    <script>
        (function () {
            'use strict';

            var due = {{ $summary['due'] }};
            var el = function (id) { return document.getElementById(id); };

            if (!el('amount')) return;

            var parts = ['amount', 'other_less_amount', 'vat_deducted_amount', 'ait_deducted_amount'];

            function recalc() {
                var settling = parts.reduce(function (total, id) {
                    return total + (parseFloat(el(id).value) || 0);
                }, 0);

                var left = Math.round((due - settling) * 100) / 100;

                el('tSettling').textContent = settling.toFixed(2);
                el('tLeft').textContent = left.toFixed(2);
                el('tLeft').className = 'text-end ' + (left < -0.009 ? 'text-danger fw-bold' : '');

                // The server refuses more than the bill; say so before they try.
                el('submitReceive').disabled = settling <= 0 || left < -0.009;

                // The bank block only matters when cash actually changes hands.
                var cash = (parseFloat(el('amount').value) || 0) > 0;
                var block = el('bankBlock');
                if (block) {
                    block.classList.toggle('d-none', !cash);
                    block.querySelectorAll('select, input').forEach(function (field) {
                        if (cash) { field.setAttribute('required', 'required'); }
                        else { field.removeAttribute('required'); }
                    });
                }
            }

            document.querySelectorAll('.js-scenario').forEach(function (button) {
                button.addEventListener('click', function () {
                    el('amount').value = button.dataset.cash;
                    el('vat_deducted_amount').value = button.dataset.vat;
                    el('ait_deducted_amount').value = button.dataset.ait;
                    el('other_less_amount').value = 0;

                    document.querySelectorAll('.js-scenario').forEach(function (other) {
                        other.classList.toggle('btn-primary', other === button);
                        other.classList.toggle('btn-outline-primary', other !== button);
                    });

                    recalc();
                });
            });

            parts.forEach(function (id) { el(id).addEventListener('input', recalc); });

            recalc();
        })();
    </script>
@endpush
