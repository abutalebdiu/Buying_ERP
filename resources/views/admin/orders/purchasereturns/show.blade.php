@extends('admin.layouts.app', ['title' => 'Purchase Return Detail'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Purchase Return Detail')</h5></div></div>
            @if ($refundable > 0)
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#refundModal">
                    <i class="fa fa-money-bill"></i> @lang('Receive Refund')
                </button>
            @endif
            <a href="{{ route('admin.purchasereturn.edit', $purchasereturn->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-edit"></i> @lang('Edit')
            </a>
            <a href="{{ route('admin.purchasereturn.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-list"></i> @lang('Purchase Return List')
            </a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">@lang('Return Info')</h5>
                    <p>
                        <b>@lang('Purchase No')</b> :
                        @if ($purchasereturn->purchase)
                            <a href="{{ route('admin.purchase.show', $purchasereturn->purchase_id) }}">{{ $purchasereturn->purchase->pid }}</a>
                        @endif
                        <br>
                        <b>@lang('Date')</b> : {{ $purchasereturn->created_at?->format('d-m-Y') }}<br>
                        <b>@lang('Return Amount')</b> : {{ number_format($purchasereturn->amount, 2) }}<br>
                        <b>@lang('Refunded')</b> : {{ number_format($refunded, 2) }}<br>
                        <b>@lang('Payment Status')</b> :
                        <span class="btn btn-{{ statusButton($purchasereturn->payment_status) }} btn-sm">{{ $purchasereturn->payment_status }}</span>
                    </p>
                </div>
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">@lang('Supplier Info')</h5>
                    <p>
                        <b>@lang('Company Name')</b> : {{ $purchasereturn->supplier?->company_name }}<br>
                        <b>@lang('Name')</b> : {{ $purchasereturn->supplier?->name }}<br>
                        <b>@lang('Mobile')</b> : {{ $purchasereturn->supplier?->mobile }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">@lang('Returned Items')</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('SL')</th>
                            <th>@lang('Product')</th>
                            <th class="text-end">@lang('Price')</th>
                            <th class="text-end">@lang('QTY')</th>
                            <th class="text-end">@lang('Amount')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchasereturn->purchasereturndetail as $line)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $line->product?->name }}</td>
                                <td class="text-end">{{ number_format((float) $line->price, 2) }}</td>
                                <td class="text-end">{{ (float) $line->qty }}</td>
                                <td class="text-end">{{ number_format((float) $line->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        @foreach (['discount_amount' => 'Discount (−)', 'ait_amount' => 'AIT (+)', 'vat_amount' => 'VAT (+)', 'transport_amount' => 'Transport (+)', 'amount' => 'Return Amount'] as $key => $label)
                            <tr>
                                <th colspan="4" class="text-end">{{ __($label) }}</th>
                                <td class="text-end">{{ number_format((float) $purchasereturn->$key, 2) }}</td>
                            </tr>
                        @endforeach
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    @if ($refundable > 0)
        <div class="modal fade" id="refundModal" tabindex="-1" aria-labelledby="refundTitle" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <form action="{{ route('admin.purchasereturnpayment.store') }}" method="POST" class="modal-content">
                    @csrf
                    <input type="hidden" name="supplier_id" value="{{ $purchasereturn->supplier_id }}">
                    <input type="hidden" name="purchase_return_id" value="{{ $purchasereturn->id }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="refundTitle">@lang('Money Received From Supplier')</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <x-method-account-fields />
                            <x-form-field label="Amount" name="amount" required>
                                <input type="number" step="0.01" min="0.01" max="{{ $refundable }}" name="amount"
                                    class="form-control" value="{{ old('amount', $refundable) }}" required>
                                <small class="text-muted">@lang('Receivable now'): {{ number_format($refundable, 2) }}</small>
                            </x-form-field>
                            <x-form-field label="Date" name="date" required>
                                <input type="date" name="date" class="form-control" value="{{ old('date', date('Y-m-d')) }}" required>
                            </x-form-field>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">@lang('Close')</button>
                        <button type="submit" class="btn btn-primary">@lang('Save')</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    </div>
@endsection
