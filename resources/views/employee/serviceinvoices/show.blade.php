@extends('employee.layouts.app')

@section('content')
    @php
        $badge = ['Pending' => 'warning', 'Approved' => 'success', 'Rejected' => 'danger'][$invoice->approval_status] ?? 'secondary';
    @endphp

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0">{{ $invoice->invoice_no }}</h6>
            <span class="badge bg-{{ $badge }}">{{ __($invoice->approval_status) }}</span>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <small class="text-muted d-block">@lang('Customer')</small>
                    {{ optional($invoice->customer)->name }}
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">@lang('Service charge')</small>
                    {{ number_format((float) $invoice->amount, 2) }}
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">@lang('Customer is billed')</small>
                    <strong>{{ number_format($invoice->billed(), 2) }}</strong>
                    @if ((float) $invoice->vat_amount + (float) $invoice->ait_amount > 0)
                        <small class="text-muted d-block">
                            @lang('includes VAT') {{ number_format((float) $invoice->vat_amount, 2) }}
                            @lang('and AIT') {{ number_format((float) $invoice->ait_amount, 2) }}
                        </small>
                    @endif
                </div>
                @if ($invoice->approval_status === 'Approved')
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Collected so far')</small>
                        <strong>{{ number_format((float) $invoice->paid_amount + (float) $invoice->less_amount, 2) }}</strong>
                        <span class="badge bg-{{ ['Paid' => 'success', 'Partial' => 'warning text-dark'][$invoice->payment_status] ?? 'secondary' }}">
                            {{ __($invoice->payment_status) }}
                        </span>
                        <small class="text-muted d-block">
                            @lang('Still due') {{ number_format((float) $invoice->service_due, 2) }}
                        </small>
                    </div>
                @endif
                <div class="col-md-4">
                    <small class="text-muted d-block">@lang('Note')</small>
                    {{ $invoice->note ?: '-' }}
                </div>
                @if ($invoice->approved_at)
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Reviewed on')</small>
                        {{ $invoice->approved_at }}
                    </div>
                @endif
            </div>


        </div>
        <div class="card-footer">
            <a href="{{ route('employee.serviceinvoice.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Back')</a>
        </div>
    </div>
@endsection
