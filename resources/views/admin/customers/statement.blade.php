@extends('admin.layouts.app', ['title' => 'Customer Account Statement'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.partials.statement_summary', [
        'party' => $customer, 'sheet' => $sheet,
        'balanceLabel' => 'Current Due', 'creditLabel' => 'Customer Credit',
    ])

    <div class="card">
        <ul class="nav nav-tabs" role="tablist">
            @foreach ([
                'orders'                     => 'Order History',
                'paymentHistory'             => 'Payment History',
                'v-pills-customerduepayment' => 'Due Payment History',
                'returns'                    => 'Returns & Refunds',
                'transactionHistory'         => 'Transaction History',
            ] as $pane => $label)
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" id="{{ $pane }}-tab"
                            data-bs-toggle="pill" data-bs-target="#{{ $pane }}" role="tab" aria-controls="{{ $pane }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}">@lang($label)</button>
                </li>
            @endforeach
        </ul>
        <div class="card-body">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="orders" role="tabpanel" aria-labelledby="orders-tab">
                    <div class="table-responsive">
                        @include('admin.customers.partials.__order_list')
                    </div>
                </div>
                @foreach (['paymentHistory', 'v-pills-customerduepayment', 'returns', 'transactionHistory'] as $pane)
                    <div class="tab-pane fade" id="{{ $pane }}" role="tabpanel" aria-labelledby="{{ $pane }}-tab">
                        {{-- Loaded on first open by the script at the bottom --}}
                        <div class="tab-lazy table-responsive" data-tab="{{ $pane }}">
                            <div class="text-center text-muted py-4">@lang('Loading…')</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @include('admin.accounts.settlements.history', ['userId' => $customer->id, 'party' => 'customer'])

    @if ($sheet['balance'] > 0.004 && adminCan('admin.customerduepayment.store'))
        @include('admin.partials.statement_due_modal', ['side' => 'customer', 'party' => $customer, 'due' => $sheet['balance']])
    @endif
    </div>
@endsection

@push('breadcrumb-plugins')
    <x-back route="{{ route('admin.customers.all') }}" />
    @if (adminCan('admin.customers.detail'))
        <a href="{{ route('admin.customers.detail', $customer->id) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-person"></i> @lang('Profile')
        </a>
    @endif
    @if (adminCan('admin.customers.ledger'))
        <a href="{{ route('admin.customers.ledger', $customer->id) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-printer"></i> @lang('Statement (Print / Excel)')
        </a>
    @endif
    @if (adminCan('admin.customersettlement.create'))
        <a href="{{ route('admin.customersettlement.create', ['user_id' => $customer->id]) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-left-right"></i> @lang('Settlement')
        </a>
    @endif
    @if ($sheet['balance'] > 0.004 && adminCan('admin.customerduepayment.store'))
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#duePaymentModal">
            <i class="bi bi-cash-coin"></i> @lang('Receive Due')
        </button>
    @endif
@endpush

@push('script')
    <script>
        "use strict";

        // Each statement tab fetches its own table the first time it is opened,
        // so a customer with a long history does not pay for every tab up front.
        (function () {
            var url = @json(route('admin.customers.statement', $customer->id));

            $('[data-bs-toggle="pill"]').on('shown.bs.tab', function () {
                var target = $($(this).data('bs-target'));
                var $lazy = target.find('.tab-lazy');

                if (!$lazy.length || $lazy.data('loaded')) return;

                $lazy.data('loaded', true);
                $.get(url, { tab: $lazy.data('tab') })
                    .done(function (html) { $lazy.html(html); })
                    .fail(function () {
                        $lazy.data('loaded', false);
                        $lazy.html('<div class="text-danger text-center py-3">' + @json(__('Could not load this tab.')) + '</div>');
                    });
            });
        })();
    </script>
@endpush
