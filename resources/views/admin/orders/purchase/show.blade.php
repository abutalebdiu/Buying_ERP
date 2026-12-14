@extends('admin.layouts.app', ['title' => 'Purchase Detail'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Purchase Detail') — {{ $purchase->pid }}</h5></div></div>
            @if ($figures['due'] > 0)
                <a href="{{ route('admin.ordersupplierpayment.create', ['purchase_id' => $purchase->id]) }}" class="btn btn-success btn-sm">
                    <i class="fa fa-money-bill"></i> @lang('Make Payment')
                </a>
            @endif
            <a href="{{ route('admin.purchasereturn.create', ['purchase_id' => $purchase->id]) }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-undo"></i> @lang('Return')
            </a>
            <a href="{{ route('admin.purchase.edit', $purchase->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-edit"></i> @lang('Edit')
            </a>
            <a href="{{ route('admin.purchase.invoice.print', $purchase->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-print"></i> @lang('Print')
            </a>
            <a href="{{ route('admin.purchase.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-list"></i> @lang('Purchase List')
            </a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">@lang('Purchase Info')</h5>
                    <p>
                        <b>@lang('Purchase No')</b> : {{ $purchase->pid }}<br>
                        <b>@lang('Date')</b> : {{ $purchase->date }}<br>
                        <b>@lang('Supplier Invoice No')</b> : {{ $purchase->reference_invoice_no }}<br>
                        <b>@lang('Reference Name')</b> : {{ $purchase->media }}<br>
                        <b>@lang('Payment Status')</b> :
                        <span class="btn btn-{{ statusButton($purchase->payment_status) }} btn-sm">{{ $purchase->payment_status }}</span>
                    </p>
                </div>
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">@lang('Supplier Info')</h5>
                    <p>
                        <b>@lang('Company Name')</b> : {{ $purchase->supplier?->company_name }}<br>
                        <b>@lang('Name')</b> : {{ $purchase->supplier?->name }}<br>
                        <b>@lang('Mobile')</b> : {{ $purchase->supplier?->mobile }}<br>
                        <b>@lang('Email')</b> : {{ $purchase->supplier?->email }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">@lang('Product Detail')</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('SL')</th>
                            <th>@lang('Product')</th>
                            <th class="text-end">@lang('Price')</th>
                            <th class="text-end">@lang('QTY')</th>
                            <th class="text-end">@lang('Returned')</th>
                            <th class="text-end">@lang('Amount')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchase->purchasedetail as $line)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    {{ $line->product?->name }}
                                    @if ($line->note)
                                        <small class="d-block text-muted">{{ $line->note }}</small>
                                    @endif
                                </td>
                                <td class="text-end">{{ number_format((float) $line->price, 2) }}</td>
                                <td class="text-end">{{ (float) $line->qty }}</td>
                                <td class="text-end">{{ (float) $line->returndetails->sum('qty') }}</td>
                                <td class="text-end">{{ number_format((float) $line->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        @php
                            $rows = [
                                'Sub Total' => $purchase->sub_total,
                                'Discount (−)' => $purchase->discount,
                                'AIT (+)' => $purchase->ait,
                                'VAT (+)' => $purchase->vat,
                                'Transport Cost (+)' => $purchase->transport_cost,
                                'Grand Total' => $purchase->totalamount,
                                'Return Amount (−)' => $figures['returned'],
                                'Paid Amount (−)' => $figures['paid'],
                                'Refunded by Supplier (+)' => $figures['refunded'],
                                'Due Payment / Settlement (−)' => $figures['adjusted'],
                                'Purchase Due' => $figures['due'],
                                'Previous Due' => $purchase->previous_due,
                                'Supplier Due' => $purchase->supplier_due,
                            ];
                        @endphp
                        @foreach ($rows as $label => $value)
                            <tr>
                                <th colspan="5" class="text-end">{{ __($label) }}</th>
                                <td class="text-end">{{ number_format((float) $value, 2) }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <th>@lang('In Words')</th>
                            <td colspan="5">{{ \App\Lib\TakaInWords::of($purchase->totalamount) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    @include('admin.orders.documents.show_extras', [
        'note' => $purchase->note,
        'termSets' => ['Terms & Conditions' => $purchase->terms],
    ])

    <div class="card">
        <div class="card-header"><h5 class="mb-0">@lang('Payments')</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Tnx No')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Payment Method')</th>
                            <th>@lang('Account')</th>
                            <th>@lang('Note')</th>
                            <th class="text-end">@lang('Advance Amount')</th>
                            <th class="text-end">@lang('Amount')</th>
                            <th class="text-end">@lang('Less Amount')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $item)
                            <tr>
                                <td><a href="{{ route('admin.ordersupplierpayment.edit', $item->id) }}">{{ $item->tnx_no }}</a></td>
                                <td>{{ $item->date }}</td>
                                <td>{{ $item->paymentmethod?->name }}</td>
                                <td>{{ $item->account?->title }}</td>
                                <td>{{ $item->note }}</td>
                                <td class="text-end">{{ number_format((float) $item->advance_amount, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $item->amount, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $item->less_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">@lang('No payment yet')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>
@endsection
