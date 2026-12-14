@extends('admin.layouts.app', ['title' => 'Service Invoice Payment'])

@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Service Invoice Payment')</h6>

            <span class="badge bg-{{ statusButton($payment->status) }}">{{ $payment->status }}</span>

            <a href="{{ route('admin.serviceinvoicepayment.edit', $payment->id) }}"
               class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil"></i> @lang('Edit')
            </a>
            <a href="{{ route('admin.serviceinvoicepayment.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Payment List')
            </a>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('Customer')</h6></div>
                        <div class="card-body">
                            <div class="fw-semibold">
                                {{ optional($payment->customer)->company_name ?: optional($payment->customer)->name ?: '—' }}
                            </div>
                            <div class="text-muted small">{{ optional($payment->customer)->mobile }}</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('Paid')</h6></div>
                        <div class="card-body d-flex align-items-center">
                            <div class="fs-3 fw-semibold text-success">
                                {{ gs('cur_sym') }}{{ number_format((float) $payment->amount, 2) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <dl class="row mb-0">
                <dt class="col-6 col-md-2 text-muted">@lang('Transaction No')</dt>
                <dd class="col-6 col-md-4">{{ $payment->tnx_no ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Date')</dt>
                <dd class="col-6 col-md-4">{{ $payment->date }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Against Invoice')</dt>
                <dd class="col-6 col-md-4">
                    {{ optional($payment->serviceinvoice)->invoice_no ?: '—' }}
                    @if ($payment->serviceinvoice)
                        <span class="text-muted small">
                            ({{ number_format((float) $payment->serviceinvoice->amount, 2) }})
                        </span>
                    @endif
                </dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Payment Method')</dt>
                <dd class="col-6 col-md-4">{{ optional($payment->paymentmethod)->name ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Account')</dt>
                <dd class="col-6 col-md-4">{{ optional($payment->account)->title ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Entry User')</dt>
                <dd class="col-6 col-md-4">{{ optional($payment->entryuser)->name ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Note')</dt>
                <dd class="col-6 col-md-10">{{ $payment->note ?: '—' }}</dd>
            </dl>
        </div>
    </div>
@endsection
