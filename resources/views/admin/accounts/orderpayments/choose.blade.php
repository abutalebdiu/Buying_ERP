@extends('admin.layouts.app', ['title' => 'Receive Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-cash-coin"></i></span><div><h5 class="erp-title">@lang('Choose an invoice to receive against')</h5></div></div>
            @if (count($orders))
                <input type="search" id="invoiceFilter" class="form-control form-control-sm w-auto"
                       aria-label="@lang('Search')" placeholder="@lang('Customer, mobile or invoice no')" autofocus>
            @endif
        </div>
        <div class="card-body">
            @if (!count($orders))
                <p class="text-center text-muted my-4">@lang('No invoice has anything due.')</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped mb-0" id="dueInvoices">
                        <thead>
                            <tr>
                                <th>@lang('Action')</th>
                                <th>@lang('Invoice')</th>
                                <th>@lang('Date')</th>
                                <th>@lang('Customer')</th>
                                <th>@lang('Mobile')</th>
                                <th class="text-end">@lang('Bill Total')</th>
                                <th class="text-end">@lang('Due')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                                <i class="fa-solid fa-ellipsis-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a href="{{ route('admin.orderpayment.create', ['order_id' => $order->id]) }}"
                                                        class="dropdown-item text-success">@lang('Receive')</a>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                    <td>{{ $order->invoice_no ?: $order->oid }}</td>
                                    <td>{{ date('d M Y', strtotime($order->date)) }}</td>
                                    <td style="text-align: left">{{ $order->customer?->company_name ?: $order->customer?->name }}</td>
                                    <td>{{ $order->customer?->mobile }}</td>
                                    <td class="text-end">{{ showAmount($order->totalamount) }}</td>
                                    <td class="text-end fw-bold">{{ showAmount($order->order_due) }}</td>
                                </tr>
                            @endforeach
                            <tr id="noMatch" class="d-none">
                                <td colspan="7" class="text-center text-muted">@lang('No invoice matches.')</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="text-muted small mb-0 mt-3">
                    @lang('A balance brought forward has no invoice. Receive it as a due payment.')
                    @if (adminCan('admin.customerduepayment.create'))
                        <a href="{{ route('admin.customerduepayment.create') }}">@lang('Due Payment')</a>
                    @endif
                </p>
            @endif
        </div>
    </div>
    </div>
@endsection

@push('script')
<script>
    (function () {
        'use strict';

        var box = document.getElementById('invoiceFilter');
        if (!box) { return; }

        var rows = document.querySelectorAll('#dueInvoices tbody tr:not(#noMatch)');

        box.addEventListener('input', function () {
            var term = box.value.trim().toLowerCase();
            var shown = 0;

            rows.forEach(function (row) {
                var match = row.textContent.toLowerCase().indexOf(term) !== -1;
                row.classList.toggle('d-none', !match);
                shown += match ? 1 : 0;
            });

            document.getElementById('noMatch').classList.toggle('d-none', shown > 0);
        });
    })();
</script>
@endpush
