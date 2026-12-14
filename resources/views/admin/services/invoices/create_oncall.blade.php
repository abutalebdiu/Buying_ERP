@extends('admin.layouts.app', ['title' => 'One Call Service Bill'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.orders.documents.errors')

    <form action="{{ route('admin.serviceinvoice.store') }}" method="POST" id="serviceBillForm">
        @csrf
        <input type="hidden" name="type" value="One Call">

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-tools"></i></span><div><h5 class="erp-title">@lang('One Call Service Bill')</h5></div></div>
                <a href="{{ route('admin.serviceinvoice.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-list"></i> @lang('Service Bills')
                </a>
            </div>

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <label class="form-label" for="customer_id">@lang('Customer') <span class="text-danger">*</span></label>
                        <select name="customer_id" id="customer_id" class="form-select" required
                                data-vat-map="{{ $customers->pluck('service_vat', 'id')->toJson() }}"
                                data-ait-map="{{ $customers->pluck('service_ait', 'id')->toJson() }}">
                            <option value="">@lang('Choose a customer')</option>
                            @foreach ($customers as $item)
                                <option value="{{ $item->id }}" @selected(old('customer_id') == $item->id)>
                                    {{ $item->name }}{{ $item->company_name ? ' — ' . $item->company_name : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">@lang('Their contract VAT and AIT rates are filled in below; change them for this bill if you need to.')</div>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label" for="date">@lang('Date') <span class="text-danger">*</span></label>
                        <input type="date" name="date" id="date" class="form-control" required
                               value="{{ old('date', date('Y-m-d')) }}">
                    </div>

                    <div class="col-6 col-md-4">
                        <label class="form-label" for="amount">@lang('Service Charge') <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="amount"
                               class="form-control text-end" required value="{{ old('amount') }}">
                        <div class="form-text">@lang('Before discount and tax.')</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="note">@lang('What the job was')</label>
                        <textarea name="note" id="note" class="form-control" rows="2"
                                  maxlength="500">{{ old('note', 'One call service') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-calculator"></i> @lang('Money')</h6></div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ([
                        ['discount', 'Discount', 'Fixed'],
                        ['ait', 'AIT', 'Percentage'],
                        ['vat', 'VAT', 'Percentage'],
                    ] as [$key, $label, $defaultType])
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="{{ $key }}">{{ __($label) }}</label>
                            <div class="input-group">
                                <select name="{{ $key }}_type" id="{{ $key }}_type" class="form-select"
                                        style="max-width:130px" aria-label="{{ __($label) }} {{ __('type') }}">
                                    @foreach (['Fixed', 'Percentage'] as $option)
                                        <option value="{{ $option }}" @selected(old($key . '_type', $defaultType) === $option)>
                                            {{ __($option) }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="number" step="0.01" min="0" name="{{ $key }}" id="{{ $key }}"
                                       class="form-control text-end js-money" value="{{ old($key, 0) }}">
                            </div>
                        </div>
                    @endforeach
                </div>

                <hr>

                {{-- The browser only previews; App\Lib\DocumentTotals works it
                     out again on the server and that is what gets saved. --}}
                <div class="row justify-content-end">
                    <div class="col-12 col-md-6 col-xl-5">
                        <table class="table table-sm align-middle totals">
                            <tbody>
                                @foreach ([
                                    ['Service charge', 'tSub'],
                                    ['Less discount', 'tDiscount'],
                                    ['AIT', 'tAit'],
                                    ['VAT', 'tVat'],
                                ] as [$label, $id])
                                    <tr>
                                        <th>{{ __($label) }}</th>
                                        <td class="text-end" id="{{ $id }}">0.00</td>
                                    </tr>
                                @endforeach
                                <tr class="table-active">
                                    <th>@lang('Total to bill')</th>
                                    <td class="text-end fw-bold fs-5" id="tTotal">0.00</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex gap-2">
                <a href="{{ route('admin.serviceinvoice.index') }}" class="btn btn-outline-secondary">@lang('Cancel')</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> @lang('Raise Bill')</button>
            </div>
        </div>
    </form>
    </div>
@endsection

@push('script')
    <script>
        (function () {
            'use strict';

            var el = function (id) { return document.getElementById(id); };
            var num = function (id) { return parseFloat(el(id).value) || 0; };
            var money = function (v) { return (Math.round((v || 0) * 100) / 100).toFixed(2); };

            // Mirrors App\Lib\DocumentTotals::calculate() exactly. If one
            // changes, the other has to — the server's answer is the one saved,
            // so a drift here shows up as the preview disagreeing with the bill.
            function recalc() {
                var sub = num('amount');
                var discount = el('discount_type').value === 'Percentage'
                    ? sub * num('discount') / 100 : num('discount');

                discount = Math.min(discount, sub);

                var base = sub - discount;
                var aitRate = num('ait');
                var ait = el('ait_type').value === 'Percentage'
                    ? (aitRate < 100 ? base * aitRate / (100 - aitRate) : 0) : aitRate;
                var vat = el('vat_type').value === 'Percentage'
                    ? (base + ait) * num('vat') / 100 : num('vat');

                el('tSub').textContent = money(sub);
                el('tDiscount').textContent = money(discount);
                el('tAit').textContent = money(ait);
                el('tVat').textContent = money(vat);
                el('tTotal').textContent = money(base + ait + vat);
            }

            // Choosing a customer brings their contract rates in.
            var customer = el('customer_id');
            var vatMap = JSON.parse(customer.dataset.vatMap || '{}');
            var aitMap = JSON.parse(customer.dataset.aitMap || '{}');

            customer.addEventListener('change', function () {
                var vat = parseFloat(vatMap[this.value]) || 0;
                var ait = parseFloat(aitMap[this.value]) || 0;

                if (vat > 0) { el('vat_type').value = 'Percentage'; el('vat').value = vat; }
                if (ait > 0) { el('ait_type').value = 'Percentage'; el('ait').value = ait; }

                recalc();
            });

            ['amount', 'discount', 'discount_type', 'ait', 'ait_type', 'vat', 'vat_type']
                .forEach(function (id) {
                    el(id).addEventListener('input', recalc);
                    el(id).addEventListener('change', recalc);
                });

            recalc();
        })();
    </script>
@endpush

@push('style')
    <style>
        .totals th { font-weight: 500; }
    </style>
@endpush
