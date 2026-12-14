@extends('admin.layouts.app', ['title' => 'Order Return Detail'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@push('style')
    <style>
        table,
        td,
        th {
            padding: 2px !important;
        }
    </style>
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">Order Return Detail</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    @if ($refundable > 0)
                    <a href="#" class="btn btn-sm btn-outline-success" data-bs-toggle="modal"
                        data-bs-target="#order_payment">
                        <i class="fa fa-money-bill"></i> @lang('Refund Payment')
                    </a>
                @endif
                <a href="{{ route('admin.orderreturn.edit', $orderreturn->id) }}" class="btn btn-sm btn-outline-primary">
                    <i class="fa fa-edit"></i> @lang('Edit')
                </a>
                <a href="{{ route('admin.orderreturn.index') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fa fa-list"></i> @lang('Order Return List')
                </a>
                </div>

            <!-- Modal -->
            <div class="modal fade" id="order_payment" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <form action="{{ route('admin.orderreturnpayment.store') }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="exampleModalLabel"> Order Return Make Payment
                                </h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label for="" class="form-label">Customer Name:
                                                {{ $orderreturn->customer?->name }}</label>
                                            <input type="hidden" name="customer_id"
                                                value="{{ $orderreturn->customer_id }}">
                                            <input type="hidden" name="order_return_id" value="{{ $orderreturn->id }}">
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="py-2 form-group">
                                            <label  for="payment_method_id" class="form-label">Payment
                                                Method</label>
                                            <select name="payment_method_id" id="payment_method_id"
                                                class="form-control payment_method_id" required>
                                                <option value="">Select Method</option>
                                                @foreach (App\Models\Account\PaymentMethod::with('accounts')->get() as $method)
                                                    <option data-accounts="{{ $method->accounts }}"
                                                        @selected((string) old('payment_method_id') === (string) $method->id) value="{{ $method->id }}">
                                                        {{ $method->name }} </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <div class="py-2 form-group">
                                            <label class="form-label text-start" for="account_id">@lang('Account')</label>
                                            <select name="account_id" id="account_id" class="form-control account_id"
                                                required>
                                                <option value="">@lang('Select Account')</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <div class="py-2 form-group">
                                            <label for="returnTotal" class="form-label">Total Amount</label>
                                            <input type="text" id="returnTotal" value="{{ number_format($orderreturn->totalamount, 2) }}"
                                                class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="py-2 form-group">
                                            <label for="returnPaid" class="form-label">Paid Amount</label>
                                            <input type="text" id="returnPaid"
                                                value="{{ number_format($refunded, 2) }}"
                                                class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="py-2 form-group">
                                            <label for="returnUnpaid" class="form-label">Unpaid
                                                Amount</label>
                                            <input type="text" id="returnUnpaid"
                                                value="{{ number_format($orderreturn->totalamount - $refunded, 2) }}"
                                                class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="py-2 form-group">
                                            <label  for="amount" class="form-label">Pay 
                                                Amount</label>
                                            <input id="amount" type="number" step="0.01" min="0.01" max="{{ $refundable }}" name="amount"
                                                value="{{ old('amount', $refundable) }}" class="form-control" required>
                                            <small class="text-muted">@lang('Refundable now'): {{ number_format($refundable, 2) }}</small>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="py-2 form-group">
                                            <label  for="date" class="form-label">Payment Date</label>
                                            <input id="date" type="date" value="{{ old('date') ? old('date') : Date('Y-m-d') }}"
                                                name="date" class="form-control" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">@lang('Save changes')</button>
                            </div>
                        </div>
                    </form>
                    @push('script')
                        <script>
                            $('[name=payment_method_id]').on('change', function() {
                                var accounts = $(this).find('option:selected').data('accounts');
                                var option = '<option value="">Select Account</option>';
                                $.each(accounts, function(index, value) {
                                    var name = value.title;
                                    option += "<option value='" + value.id + "' " + (value.id == "" ? "selected" : "") + ">" +
                                        name + "</option>";
                                });

                                $('select[name=account_id]').html(option);
                            }).change();
                        </script>
                    @endpush
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">Order Info</h5>
                    <p>
                        Sale Order No : {{ $orderreturn->order?->oid }}, <br>
                        Date : {{ $orderreturn->order?->date }}, <br>
                        Return Amount : {{ number_format($orderreturn->totalamount, 2) }}, <br>
                        Refunded : {{ number_format($refunded, 2) }} <br>
                        Payment Status : <span
                            class="btn btn-{{ statusButton($orderreturn->payment_status) }} btn-sm">{{ $orderreturn->payment_status }}</span>

                    </p>
                </div>
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">Customer Info</h5>
                    <p>
                        Name : {{ optional($orderreturn->customer)->name }}, <br>
                        Mobile : {{ optional($orderreturn->customer)->mobile }}, <br>
                        Company : {{ optional($orderreturn->customer)->company_name }}
                    </p>
                </div>
            </div>

        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Product Return Detail</h5>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-hover table-striped">
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Product</th>
                        <th>Price</th>
                        <th>QTY</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orderreturn->orderreturndetail as $odetail)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ optional($odetail->product)->name }}</td>
                            <td>{{ $odetail->price }}</td>
                            <td>{{ $odetail->qty }}</td>
                            <td>{{ number_format($odetail->amount, 2) }}</td>

                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-dark">
                        <td></td>
                        <td class="text-white">
                            Total
                        </td>
                        <td class="text-white"> 
                        </td>
                        <td class="text-white">{{ $orderreturn->orderreturndetail->sum('qty') }}</td>
                        <td class="text-white">
                            {{ number_format($orderreturn->orderreturndetail->sum('amount'), 2) }}</td>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">@lang('Discount')</th>
                        <td>- {{ number_format($orderreturn->discount_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">@lang('AIT')</th>
                        <td>+ {{ number_format($orderreturn->ait_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">@lang('VAT')</th>
                        <td>+ {{ number_format($orderreturn->vat_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">@lang('Return Amount')</th>
                        <th>{{ number_format($orderreturn->totalamount, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    </div>
 
@endsection
