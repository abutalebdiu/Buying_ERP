@extends('employee.layouts.app')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <form action="{{ route('employee.serviceinvoice.store') }}" method="POST" id="billForm">
                @csrf

                <div class="card">
                    <div class="card-header"><h6 class="mb-0"><i class="bi bi-tools"></i> @lang('New Service Bill')</h6></div>
                    <div class="card-body">
                        <p class="text-muted">
                            @lang('Raise the charge for a job you have done. It goes to accounts for approval — nothing is billed to the customer and no money is collected until they approve it.')
                        </p>

                        <div class="row g-3">
                            <div class="col-12 col-md-7">
                                <label class="form-label" for="customer_id">@lang('Customer') <span class="text-danger">*</span></label>
                                <select id="customer_id" name="customer_id" class="form-select" required
                                        data-vat-map="{{ $customers->pluck('service_vat', 'id')->toJson() }}"
                                        data-ait-map="{{ $customers->pluck('service_ait', 'id')->toJson() }}">
                                    <option value="">@lang('Select customer')</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                            {{ $customer->name }}{{ $customer->company_name ? ' — ' . $customer->company_name : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-5">
                                <label class="form-label" for="date">@lang('Date of the job') <span class="text-danger">*</span></label>
                                <input id="date" type="date" name="date" class="form-control" required
                                       value="{{ old('date', date('Y-m-d')) }}">
                            </div>

                            <div class="col-12 col-md-5">
                                <label class="form-label" for="amount">@lang('Service charge') <span class="text-danger">*</span></label>
                                <input id="amount" type="number" step="0.01" min="0.01" name="amount"
                                       class="form-control text-end" value="{{ old('amount') }}" required>
                                <div class="form-text">@lang('Before VAT and AIT.')</div>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="note">@lang('What the job was') <span class="text-danger">*</span></label>
                                <textarea id="note" name="note" rows="3" class="form-control" required
                                          maxlength="500">{{ old('note') }}</textarea>
                            </div>
                        </div>

                        {{-- VAT and AIT are the customer's contract rates. The
                             employee is raising a charge, not setting tax
                             policy, so this only shows what will be billed. --}}
                        <div class="alert alert-light border mt-3 mb-0" id="taxPreview">
                            <div class="d-flex justify-content-between">
                                <span>@lang('Service charge')</span><strong id="pSub">0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>@lang('AIT') <small class="text-muted" id="pAitRate"></small></span><strong id="pAit">0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>@lang('VAT') <small class="text-muted" id="pVatRate"></small></span><strong id="pVat">0.00</strong>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between">
                                <span class="fw-semibold">@lang('Customer will be billed')</span>
                                <strong class="fs-5" id="pTotal">0.00</strong>
                            </div>
                            <small class="text-muted" id="pNote">@lang('Choose a customer to see their contract rates.')</small>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send"></i> @lang('Submit for Approval')
                        </button>
                        <a href="{{ route('employee.serviceinvoice.index') }}" class="btn btn-outline-secondary">@lang('Cancel')</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('script')
    <script>
        (function () {
            'use strict';

            var el = function (id) { return document.getElementById(id); };
            var money = function (v) { return (Math.round((v || 0) * 100) / 100).toFixed(2); };

            var customer = el('customer_id');
            var vatMap = JSON.parse(customer.dataset.vatMap || '{}');
            var aitMap = JSON.parse(customer.dataset.aitMap || '{}');

            // Mirrors App\Lib\DocumentTotals: AIT is grossed up, VAT is
            // charged on the charge plus AIT. The server works it out again.
            function preview() {
                var sub = parseFloat(el('amount').value) || 0;
                var vatRate = parseFloat(vatMap[customer.value]) || 0;
                var aitRate = parseFloat(aitMap[customer.value]) || 0;

                var ait = aitRate > 0 && aitRate < 100 ? sub * aitRate / (100 - aitRate) : 0;
                var vat = (sub + ait) * vatRate / 100;

                el('pSub').textContent = money(sub);
                el('pAit').textContent = money(ait);
                el('pVat').textContent = money(vat);
                el('pTotal').textContent = money(sub + ait + vat);
                el('pAitRate').textContent = aitRate > 0 ? '(' + aitRate + '%)' : '';
                el('pVatRate').textContent = vatRate > 0 ? '(' + vatRate + '%)' : '';

                el('pNote').textContent = customer.value
                    ? (vatRate || aitRate
                        ? @json(__('These are the customer\'s contract rates. Accounts can change them before approving.'))
                        : @json(__('This customer has no VAT or AIT on their contract.')))
                    : @json(__('Choose a customer to see their contract rates.'));
            }

            customer.addEventListener('change', preview);
            el('amount').addEventListener('input', preview);
            preview();
        })();
    </script>
@endpush
