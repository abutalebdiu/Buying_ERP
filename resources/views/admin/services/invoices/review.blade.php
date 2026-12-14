@extends('admin.layouts.app', ['title' => 'Review Service Bill'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @include('admin.orders.documents.errors')

    <div class="row g-3 justify-content-center">
        <div class="col-12 col-xl-9">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-clipboard-check"></i></span><div><h5 class="erp-title">{{ $invoice->invoice_no }}</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-{{ ['Approved' => 'success', 'Rejected' => 'danger'][$invoice->approval_status] ?? 'warning text-dark' }}">
                            {{ __($invoice->approval_status) }}
                        </span>
                </div>
                    <a href="{{ route('admin.serviceinvoice.index', ['approval_status' => 'Pending']) }}"
                       class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> @lang('Back')</a>
                </div>

                <div class="card-body">
                    <div class="row g-3 mb-3">
                        @foreach ([
                            ['Customer', $invoice->customer?->company_name ?: $invoice->customer?->name],
                            ['Raised by', $invoice->employee?->name ?? __('Admin')],
                            ['Submitted', $invoice->created_at?->format('d M Y')],
                        ] as [$label, $value])
                            <div class="col-12 col-md-4">
                                <div class="text-muted small">{{ __($label) }}</div>
                                <div class="fw-semibold">{{ $value }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="alert alert-light border">
                        <i class="bi bi-chat-left-text"></i> <strong>@lang('What the job was')</strong><br>
                        {{ $invoice->note }}
                    </div>

                    @if ($invoice->approval_status === 'Pending')
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            @lang('Nothing has reached the books yet. Approving is what bills the customer, puts it in the service due and lets it be collected.')
                        </div>

                        <form method="POST" action="{{ route('admin.serviceinvoice.approve', $invoice->id) }}" id="reviewForm">
                            @csrf
                            <div class="row g-3">
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="date">@lang('Date') <span class="text-danger">*</span></label>
                                    <input type="date" name="date" id="date" class="form-control" required
                                           value="{{ old('date', optional($invoice->date)->format('Y-m-d') ?: $invoice->created_at->format('Y-m-d')) }}">
                                </div>

                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="amount">@lang('Service charge') <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0.01" name="amount" id="amount"
                                           class="form-control text-end" required
                                           value="{{ old('amount', (float) $invoice->sub_total ?: $invoice->amount) }}">
                                </div>

                                @foreach ([
                                    ['discount', 'Discount', $invoice->discount_type ?: 'Fixed', $invoice->discount],
                                    ['ait', 'AIT', $invoice->ait_type ?: 'Percentage', $invoice->ait],
                                    ['vat', 'VAT', $invoice->vat_type ?: 'Percentage', $invoice->vat],
                                ] as [$key, $label, $type, $value])
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="{{ $key }}">{{ __($label) }}</label>
                                        <div class="input-group">
                                            <select name="{{ $key }}_type" id="{{ $key }}_type" class="form-select"
                                                    style="max-width:130px" aria-label="{{ __($label) }} {{ __('type') }}">
                                                @foreach (['Fixed', 'Percentage'] as $option)
                                                    <option value="{{ $option }}" @selected(old($key . '_type', $type) === $option)>
                                                        {{ __($option) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="number" step="0.01" min="0" name="{{ $key }}" id="{{ $key }}"
                                                   class="form-control text-end" value="{{ old($key, $value ?: 0) }}">
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="row justify-content-end mt-3">
                                <div class="col-12 col-md-6">
                                    <table class="table table-sm align-middle">
                                        <tbody>
                                            @foreach ([['Service charge', 'rSub'], ['Less discount', 'rDiscount'], ['AIT', 'rAit'], ['VAT', 'rVat']] as [$label, $id])
                                                <tr><th>{{ __($label) }}</th><td class="text-end" id="{{ $id }}">0.00</td></tr>
                                            @endforeach
                                            <tr class="table-active">
                                                <th>@lang('Customer will be billed')</th>
                                                <th class="text-end fs-5" id="rTotal">0.00</th>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-lg"></i> @lang('Approve and bill')
                                </button>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                    <i class="bi bi-x-lg"></i> @lang('Reject')
                                </button>
                            </div>
                        </form>
                    @else
                        <table class="table table-sm align-middle">
                            <tbody>
                                <tr><th>@lang('Service charge')</th><td class="text-end">{{ $money($summary['base']) }}</td></tr>
                                <tr><th>@lang('AIT')</th><td class="text-end">{{ $money($summary['ait']) }}</td></tr>
                                <tr><th>@lang('VAT')</th><td class="text-end">{{ $money($summary['vat']) }}</td></tr>
                                <tr class="table-active"><th>@lang('Billed')</th><th class="text-end">{{ $money($summary['billed']) }}</th></tr>
                                <tr><th>@lang('Collected')</th><td class="text-end">{{ $money($summary['settled']) }}</td></tr>
                                <tr><th>@lang('Still due')</th><th class="text-end">{{ $money($summary['due']) }}</th></tr>
                            </tbody>
                        </table>

                        @if ($invoice->approval_status === 'Approved' && $summary['due'] > 0)
                            <a href="{{ route('admin.serviceinvoicepayment.receive', ['service_invoice_id' => $invoice->id]) }}"
                               class="btn btn-primary"><i class="bi bi-cash-coin"></i> @lang('Receive payment')</a>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($invoice->approval_status === 'Pending')
        <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.serviceinvoice.reject', $invoice->id) }}">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h6 class="modal-title">@lang('Reject') {{ $invoice->invoice_no }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                        </div>
                        <div class="modal-body">
                            <p>@lang('It goes back to the employee and never reaches the books.')</p>
                            {{-- `reject_reason` is what ApprovesSubmissions reads;
                                 it appends it to the bill's note. --}}
                            <label class="form-label" for="reject_reason">@lang('Why')</label>
                            <input type="text" name="reject_reason" id="reject_reason" class="form-control" maxlength="255"
                                   placeholder="@lang('The customer disputes the charge')">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                            <button type="submit" class="btn btn-danger">@lang('Reject')</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
    </div>
@endsection

@push('script')
    @if ($invoice->approval_status === 'Pending')
        <script>
            (function () {
                'use strict';

                var el = function (id) { return document.getElementById(id); };
                var num = function (id) { return parseFloat(el(id).value) || 0; };
                var money = function (v) { return (Math.round((v || 0) * 100) / 100).toFixed(2); };

                // Mirrors App\Lib\DocumentTotals; the server recalculates on save.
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

                    el('rSub').textContent = money(sub);
                    el('rDiscount').textContent = money(discount);
                    el('rAit').textContent = money(ait);
                    el('rVat').textContent = money(vat);
                    el('rTotal').textContent = money(base + ait + vat);
                }

                ['amount', 'discount', 'discount_type', 'ait', 'ait_type', 'vat', 'vat_type']
                    .forEach(function (id) {
                        el(id).addEventListener('input', recalc);
                        el(id).addEventListener('change', recalc);
                    });

                recalc();
            })();
        </script>
    @endif
@endpush
