@extends('admin.layouts.app', ['title' => 'Order Detail'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $money = fn ($v) => number_format((float) $v, 2);
        $tone = ['Paid' => 'success', 'Partial' => 'warning', 'Unpaid' => 'danger'][$order->payment_status] ?? 'secondary';
        $customer = $order->customer;
        $returned = $order->orderreturn->isNotEmpty();
    @endphp

    {{-- ------------------------------------------------ header --}}
    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 align-items-start">
                <div class="me-auto">
                    <h4 class="mb-1">{{ $order->invoice_no ?: $order->oid }}
                        <span class="badge bg-{{ $tone }} {{ $tone === 'warning' ? 'text-dark' : '' }}">{{ __($order->payment_status) }}</span>
                        @if ($summary['credit'] > 0)
                            <span class="badge bg-info text-dark">@lang('Customer credit') {{ $money($summary['credit']) }}</span>
                        @endif
                        @php $merchStatus = \App\Support\OrderMerch::status($order); @endphp
                        <span class="badge bg-light text-dark border" title="@lang('Merchandising status')"><i class="bi bi-flag"></i> {{ __($merchStatus) }}</span>
                    </h4>
                    <div class="text-muted">
                        <i class="bi bi-building"></i> {{ $customer?->company_name ?: $customer?->name }}
                        &nbsp;·&nbsp; <i class="bi bi-calendar3"></i> {{ $order->date }}
                    </div>
                </div>
                @if ($summary['due'] > 0)
                    <a href="{{ route('admin.orderpayment.create', ['order_id' => $order->id]) }}" class="btn btn-success">
                        <i class="bi bi-cash-coin"></i> @lang('Receive Payment')
                    </a>
                @endif
                @if (adminCan('admin.ordermerch.show'))
                    <a href="{{ route('admin.ordermerch.show', $order->id) }}" class="btn btn-primary">
                        <i class="bi bi-kanban"></i> @lang('Merchandising')
                    </a>
                @endif
                @if (adminCan('admin.order.create'))
                    <a href="{{ route('admin.order.create', ['copy_from' => $order->id]) }}" class="btn btn-outline-secondary" title="@lang('A new order starting from this one')">
                        <i class="bi bi-copy"></i> @lang('Copy')
                    </a>
                @endif
                <a href="{{ route('admin.order.invoice.print', $order->id) }}" target="_blank" class="btn btn-outline-primary">
                    <i class="bi bi-printer"></i> @lang('Invoice')
                </a>
                <a href="{{ route('admin.order.challan.print', $order->id) }}" target="_blank" class="btn btn-outline-primary">
                    <i class="bi bi-truck"></i> @lang('Challan')
                </a>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">@lang('More')</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('admin.order.edit', $order->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.orderreturn.create', ['order_id' => $order->id]) }}"><i class="bi bi-arrow-counterclockwise"></i> @lang('Order Return')</a></li>
                        @if ($customer)
                            <li><a class="dropdown-item" href="{{ route('admin.customers.ledger', $customer->id) }}"><i class="bi bi-journal-text"></i> @lang('Customer Statement')</a></li>
                        @endif
                        <li><a class="dropdown-item" href="{{ route('admin.order.index') }}"><i class="bi bi-list-ul"></i> @lang('Order List')</a></li>
                    </ul>
                </div>
            </div>

            <div class="progress mt-3" style="height: 8px" role="progressbar" aria-label="@lang('Settled')" aria-valuenow="{{ $summary['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar bg-{{ $summary['percent'] >= 100 ? 'success' : 'warning' }}" style="width: {{ $summary['percent'] }}%"></div>
            </div>
            <small class="text-muted">{{ $summary['percent'] }}% @lang('settled')</small>
        </div>
    </div>

    {{-- ------------------------------------------------ headline figures --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['Bill Total', $summary['net'], 'primary', 'bi-receipt', $summary['returned'] > 0 ? __('after returns') : __('with VAT & AIT')],
            ['Money Received', $summary['cash'] + $summary['advance'], 'success', 'bi-cash-stack', __('cash / bank') . ' ' . $money($summary['cash']) . ' · ' . __('advance') . ' ' . $money($summary['advance'])],
            ['Tax Deducted', $summary['vat_cut'] + $summary['ait_cut'], 'info', 'bi-percent', 'VAT ' . $money($summary['vat_cut']) . ' · AIT ' . $money($summary['ait_cut'])],
            ['Due', $summary['due'], $summary['due'] > 0 ? 'danger' : 'success', 'bi-hourglass-split', $summary['due'] > 0 ? __('still to receive') : __('nothing to receive')],
        ] as [$label, $value, $color, $icon, $hint])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $color }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $color }}"></i></div>
                        <div class="fs-4 fw-bold text-{{ $color }}">{{ $money($value) }}</div>
                        <small class="text-muted">{{ $hint }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ------------------------------------------------ parties --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Order Info')</h5></div></div></div>
                <div class="card-body">
                    <table class="table table-sm mb-0 facts">
                        <tr><th>@lang('Order No')</th><td>{{ $order->oid }}</td></tr>
                        <tr><th>@lang('Invoice No')</th><td>{{ $order->invoice_no ?: '—' }}</td></tr>
                        <tr><th>@lang('PO No / Date')</th><td>{{ $order->po_number ?: '—' }} {{ $order->po_date ? '· ' . $order->po_date : '' }}</td></tr>
                        <tr><th>@lang('Reference')</th><td>{{ $order->reference?->name ?: '—' }}</td></tr>
                        @if ($order->quotation)
                            <tr><th>@lang('Quotation')</th><td><a href="{{ route('admin.quotation.show', $order->quotation->id) }}">{{ $order->quotation->qid }}</a></td></tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-header"><h6 class="mb-0">@lang('Customer Info')</h6></div>
                <div class="card-body">
                    <table class="table table-sm mb-2 facts">
                        <tr><th>@lang('Company Name')</th><td>{{ $customer?->company_name }}</td></tr>
                        <tr><th>@lang('Contact')</th><td>{{ $customer?->name }} · {{ $customer?->mobile }}</td></tr>
                        <tr><th>@lang('Address')</th><td>{{ $customer?->address ?: '—' }}</td></tr>
                        <tr><th>@lang('Previous Due') <small class="text-muted">(@lang('when ordered'))</small></th><td>{{ $order->previous_due === null ? '—' : $money($order->previous_due) }}</td></tr>
                        <tr><th>@lang('Total Due') <small class="text-muted">(@lang('with this order'))</small></th><td class="fw-bold">{{ $order->total_due === null ? '—' : $money($order->total_due) }}</td></tr>
                    </table>
                    <small class="text-muted">@lang('A record of that moment. Not printed on any document.')</small>
                </div>
            </div>
        </div>
    </div>

    {{-- ------------------------------------------------ items --}}
    <div class="card">
        <div class="card-header"><h6 class="mb-0">@lang('Products')</h6><small class="text-muted">@lang('Profit does not include VAT or AIT.')</small></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('SL')</th>
                            <th>@lang('Product')</th>
                            <th class="text-end">@lang('Price')</th>
                            <th class="text-end">@lang('QTY')</th>
                            <th class="text-end">@lang('Amount')</th>
                            @if ($returned)
                                <th class="text-end">@lang('Returned')</th>
                            @endif
                            <th class="text-end text-muted">@lang('Cost')</th>
                            <th class="text-end text-muted">@lang('Profit')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->orderdetail as $line)
                            @php
                                $backQty = (float) $line->orderreturndetail->sum('qty');
                                $backAmount = (float) $line->orderreturndetail->sum('amount');
                                $cost = (float) $line->purchase_total - (float) $line->orderreturndetail->sum('purchase_total');
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="product text-start">
                                    {{ $line->product?->name }}
                                    @if ($line->remarks)
                                        <small class="d-block text-muted">{{ $line->remarks }}</small>
                                    @endif
                                </td>
                                <td class="text-end">{{ $money($line->price) }}</td>
                                <td class="text-end">{{ (float) $line->qty }}</td>
                                <td class="text-end">{{ $money($line->amount) }}</td>
                                @if ($returned)
                                    <td class="text-end">{{ $backQty ? $backQty . ' (' . $money($backAmount) . ')' : '—' }}</td>
                                @endif
                                <td class="text-end text-muted">{{ $money($cost) }}</td>
                                <td class="text-end text-muted">{{ $money($line->amount - $backAmount - $cost) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    @php
                        $lineProfit = $order->orderdetail->sum(fn ($l) => $l->amount - $l->orderreturndetail->sum('amount')
                            - $l->purchase_total + $l->orderreturndetail->sum('purchase_total'));
                    @endphp
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">@lang('Total')</th>
                            <th class="text-end">{{ (float) $order->orderdetail->sum('qty') }}</th>
                            <th class="text-end">{{ $money($order->orderdetail->sum('amount')) }}</th>
                            @if ($returned)
                                <th></th>
                            @endif
                            <th class="text-end">{{ $money($order->purchase_amount - $order->return_purchase_amount) }}</th>
                            <th class="text-end">{{ $money($lineProfit) }}</th>
                        </tr>
                        @if (abs($lineProfit - $order->profit) > 0.009)
                            <tr>
                                <th colspan="{{ $returned ? 7 : 6 }}" class="text-end">@lang('Order Profit (after discount)')</th>
                                <th class="text-end">{{ $money($order->profit) }}</th>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- ------------------------------------------------ bill against settlement --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-header"><h6 class="mb-0">@lang('Bill')</h6></div>
                <div class="card-body">
                    <table class="table table-sm mb-0 sums">
                        <tr><td>@lang('Sub Total')</td><td>{{ $money($summary['sub_total']) }}</td></tr>
                        <tr><td>@lang('Less: Discount')</td><td>{{ $money($summary['discount']) }}</td></tr>
                        <tr class="fw-bold"><td>@lang('Base Amount')</td><td>{{ $money($summary['base']) }}</td></tr>
                        <tr><td>@lang('Add: AIT') {{ $order->ait_type === 'Percentage' ? '(' . (float) $order->ait . '%)' : '' }}</td><td>{{ $money($summary['ait']) }}</td></tr>
                        <tr><td>@lang('Add: VAT') {{ $order->vat_type === 'Percentage' ? '(' . (float) $order->vat . '%)' : '' }}</td><td>{{ $money($summary['vat']) }}</td></tr>
                        <tr class="fw-bold table-active"><td>@lang('Grand Total')</td><td>{{ $money($summary['total']) }}</td></tr>
                        @if ($summary['returned'] > 0)
                            <tr><td>@lang('Less: Return')</td><td>{{ $money($summary['returned']) }}</td></tr>
                            <tr class="fw-bold"><td>@lang('Net Bill')</td><td>{{ $money($summary['net']) }}</td></tr>
                        @endif
                    </table>
                    <small class="text-muted d-block mt-2">{{ \App\Lib\TakaInWords::of($summary['total']) }}</small>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-header"><h6 class="mb-0">@lang('How It Was Settled')</h6></div>
                <div class="card-body">
                    <table class="table table-sm mb-0 sums">
                        <tr class="fw-bold"><td>@lang('To be received')</td><td>{{ $money($summary['net']) }}</td></tr>
                        <tr><td>@lang('Cash / Bank')</td><td>{{ $money($summary['cash']) }}</td></tr>
                        <tr><td>@lang('Advance Adjusted')</td><td>{{ $money($summary['advance']) }}</td></tr>
                        <tr><td>@lang('VAT Deducted')</td><td>{{ $money($summary['vat_cut']) }}</td></tr>
                        <tr><td>@lang('AIT Deducted')</td><td>{{ $money($summary['ait_cut']) }}</td></tr>
                        <tr><td>@lang('Other Less')</td><td>{{ $money($summary['other']) }}</td></tr>
                        @if ($summary['adjusted'] > 0)
                            <tr><td>@lang('Due Payment / Settlement')</td><td>{{ $money($summary['adjusted']) }}</td></tr>
                        @endif
                        <tr class="fw-bold table-active"><td>@lang('Total Settled')</td><td>{{ $money($summary['settled']) }}</td></tr>
                        @if ($summary['refunded'] > 0)
                            <tr><td>@lang('Less: Refunded to Customer')</td><td>{{ $money($summary['refunded']) }}</td></tr>
                        @endif
                        <tr class="fw-bold {{ $summary['due'] > 0 ? 'text-danger' : 'text-success' }}">
                            <td>{{ $summary['credit'] > 0 ? __('Customer Credit') : __('Order Due') }}</td>
                            <td>{{ $money($summary['credit'] > 0 ? $summary['credit'] : $summary['due']) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-header"><h6 class="mb-0">@lang('VAT & AIT Position')</h6></div>
                <div class="card-body">
                    <table class="table table-sm mb-2 sums">
                        <thead><tr><th></th><th class="text-end">VAT</th><th class="text-end">AIT</th></tr></thead>
                        <tr><td>@lang('Billed')</td><td>{{ $money($summary['vat_billed']) }}</td><td class="text-end">{{ $money($summary['ait_billed']) }}</td></tr>
                        <tr><td>@lang('Deducted by customer')</td><td>{{ $money($summary['vat_cut']) }}</td><td class="text-end">{{ $money($summary['ait_cut']) }}</td></tr>
                        <tr><td>@lang('Challan received')</td><td>{{ $money($summary['vat_cut'] - $summary['vat_pending']) }}</td><td class="text-end">{{ $money($summary['ait_cut'] - $summary['ait_pending']) }}</td></tr>
                        <tr class="{{ $summary['vat_pending'] + $summary['ait_pending'] > 0 ? 'text-danger fw-bold' : '' }}">
                            <td>@lang('Challan pending')</td><td>{{ $money($summary['vat_pending']) }}</td><td class="text-end">{{ $money($summary['ait_pending']) }}</td>
                        </tr>
                    </table>
                    @if ($summary['vat_pending'] + $summary['ait_pending'] > 0)
                        <small class="text-muted">@lang('Add the challan number by editing the payment below.')</small>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ------------------------------------------------ payments --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">@lang('Payment History')</h6>
            <small class="text-muted">{{ $order->orderpayments->count() }} @lang('payment(s)')</small>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Tnx No')</th>
                            <th>@lang('Account')</th>
                            <th class="text-end">@lang('Cash / Bank')</th>
                            <th class="text-end">@lang('Advance')</th>
                            <th class="text-end">@lang('VAT')</th>
                            <th class="text-end">@lang('AIT')</th>
                            <th class="text-end">@lang('Other')</th>
                            <th class="text-end">@lang('Settled')</th>
                            <th>@lang('Note')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($order->orderpayments->sortBy([['date', 'asc'], ['id', 'asc']]) as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.orderpayment.edit', $item->id) }}" class="dropdown-item"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this payment? The order due and account balance will be recalculated.')"
                                                    data-action="{{ route('admin.orderpayment.destroy', $item->id) }}"><i class="bi bi-trash"></i> @lang('Remove')</button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $item->date }}</td>
                                <td>{{ $item->tnx_no }}<small class="d-block text-muted">{{ $item->entryuser?->name }}</small></td>
                                <td>{{ $item->account?->title ?: '—' }}<small class="d-block text-muted">{{ $item->paymentmethod?->name }}</small></td>
                                <td class="text-end">{{ $money($item->amount) }}</td>
                                <td class="text-end">{{ $money($item->advance_amount) }}</td>
                                @foreach (['vat', 'ait'] as $tax)
                                    <td class="text-end">
                                        {{ $money($item->{$tax . '_deducted_amount'}) }}
                                        @if ($item->{$tax . '_deducted_amount'} > 0)
                                            <small class="d-block {{ $item->{$tax . '_challan_no'} ? 'text-muted' : 'text-danger' }}">
                                                {{ $item->{$tax . '_challan_no'} ?: __('challan pending') }}
                                            </small>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-end">{{ $money($item->less_amount - $item->vat_deducted_amount - $item->ait_deducted_amount) }}</td>
                                <td class="text-end fw-bold">{{ $money($item->amount + $item->advance_amount + $item->less_amount) }}</td>
                                <td class="product">{{ $item->note }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted py-4">@lang('No payment received yet')</td></tr>
                        @endforelse
                    </tbody>
                    @if ($order->orderpayments->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th></th>
                                <th colspan="3" class="text-end">@lang('Total')</th>
                                <th class="text-end">{{ $money($summary['cash']) }}</th>
                                <th class="text-end">{{ $money($summary['advance']) }}</th>
                                <th class="text-end">{{ $money($summary['vat_cut']) }}</th>
                                <th class="text-end">{{ $money($summary['ait_cut']) }}</th>
                                <th class="text-end">{{ $money($summary['other']) }}</th>
                                <th class="text-end">{{ $money($summary['cash'] + $summary['advance'] + $summary['vat_cut'] + $summary['ait_cut'] + $summary['other']) }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    @if ($returned)
        <div class="card">
            <div class="card-header"><h6 class="mb-0">@lang('Returns & Refunds')</h6></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>@lang('Return')</th><th>@lang('Date')</th>
                                <th class="text-end">@lang('Return Amount')</th><th class="text-end">@lang('Refunded')</th><th>@lang('Status')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->orderreturn as $item)
                                <tr>
                                    <td><a href="{{ route('admin.orderreturn.show', $item->id) }}">RET-{{ $item->id }}</a></td>
                                    <td>{{ $item->created_at?->format('Y-m-d') }}</td>
                                    <td class="text-end">{{ $money($item->totalamount) }}</td>
                                    <td class="text-end">{{ $money($item->returnpayments->sum('amount')) }}</td>
                                    <td>{{ $item->payment_status === 'Unpaid' ? __('Set off against due') : __($item->payment_status . ' refunded') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @include('admin.orders.documents.show_extras', [
        'note' => $order->note,
        'termSets' => [
            'Invoice Terms & Conditions' => $order->terms,
            'Challan Terms & Conditions' => $order->challan_terms,
        ],
    ])

    <x-destroy-confirmation-modal />
    </div>
@endsection

@push('style')
    <style>
        .sums td:nth-child(2) { text-align: right; }
        .facts th { width: 42%; font-weight: 600; }
        .facts td, td.product { white-space: normal; }
    </style>
@endpush
