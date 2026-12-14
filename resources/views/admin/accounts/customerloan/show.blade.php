@extends('admin.layouts.app', ['title' => __('Customer Loan Show')])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Customer Loan Show')</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.customerloan.create') }}" class="btn btn-outline-primary btn-sm "> <i
                        class="bi bi-plus"></i> @lang('Add New Customer Loan')</a>

                <a href="{{ route('admin.customerloan.index') }}" class="btn btn-outline-primary btn-sm  me-2"> <i
                        class="bi bi-list"></i> @lang('Customer Loan List')</a>

                <a href="#" class="btn btn-sm btn-outline-success  me-2" data-bs-toggle="modal"
                    data-bs-target="#LoanPayment">
                    <i class="fa fa-money-bill"></i> @lang('Make Payment')
                </a>
                </div>
        </div>

        <div class="modal fade" id="LoanPayment" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <form action="{{ route('admin.customerloanpayment.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="customer_loan_id" value="{{ $customerloan->id }}">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h1 class="modal-title fs-5" id="exampleModalLabel">@lang('Customer Loan Payment')</h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="py-2 form-group">
                                        <label  for="payment_method_id" class="form-label">@lang('Payment Method')</label>
                                        <select name="payment_method_id" id="payment_method_id"
                                            class="form-select js-method-select" data-account-target="account_id" required>
                                            <option value="">@lang('Select Method')</option>
                                            @foreach (App\Models\Account\PaymentMethod::with('accounts')->get() as $method)
                                                {{-- was @selected(old('payment_method_id' == $method->id)) —
                                                     the comparison sat inside old(), so nothing was ever selected --}}
                                                <option value="{{ $method->id }}" data-accounts="{{ $method->accounts }}"
                                                    @selected((string) old('payment_method_id') === (string) $method->id)>
                                                    {{ $method->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="py-2 form-group">
                                        <label class="form-label text-start" for="account_id">@lang('Account')</label>
                                        <select name="account_id" id="account_id" class="form-select js-account-select" data-selected="" required>
                                            <option value="">@lang('Select Account')</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="py-2 form-group">
                                        <label for="" class="form-label">@lang('Total Due')</label>
                                        <input type="text" value=" {{ $customerloan->total_amount - $customerloan->customerloanpayments->sum('amount') }}" class="form-control" readonly>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="py-2 form-group">
                                        <label  for="amount" class="form-label">@lang('Amount') <span
                                                class="text-danger">*</span> </label>
                                        <input id="amount" type="text" value="" name="amount" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="py-2 form-group">
                                        <label  for="date" class="form-label">@lang('Date')</label>
                                        <input id="date" type="date" value="{{ Date('Y-m-d') }}" name="date"
                                            class="form-control">
                                    </div>
                                </div>
                                <div class="col-12 col-md-12">
                                    <div class="py-2 form-group">
                                        <label  for="note" class="form-label">@lang('Note')</label>
                                        <textarea name="note" id="note" class="form-control"></textarea>
                                    </div>
                                </div>

                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary"
                                data-bs-dismiss="modal">@lang('Close')</button>
                            <input type="submit" class="btn btn-primary float-end"
                                value="@lang('Submit')">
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


        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>@lang('Title')</th>
                            <td>{{ $customerloan->title }}</td>
                            <th>@lang('Date')</th>
                            <td>{{ (Date('d-m-Y', strtotime($customerloan->date))) }}</td>
                        </tr>
                        <tr>
                            <th>@lang('Month')</th>
                            <td> {{ optional($customerloan->month)->name }} - {{ optional($customerloan->year)->name }}
                            </td>
                            <th>@lang('Account')</th>
                            <td>{{ optional($customerloan->account)->title }}</td>
                        </tr>
                        <tr>
                            <th>@lang('Amount')</th>
                            <td> {{ (number_format($customerloan->amount)) }}</td>
                            <th>@lang('Interest')</th>
                            <td> {{ (number_format($customerloan->interest)) }}</td>
                        </tr>
                        <tr>
                            <th>@lang('Total Amount')</th>
                            <td> {{ (number_format($customerloan->total_amount)) }}</td>
                            <th>@lang('Monthly Installment')</th>
                            <td> {{ (number_format($customerloan->monthly_settlement)) }}</td>
                        </tr>
                        <tr>
                            <th>@lang('Note')</th>
                            <td colspan="3"> {{ $customerloan->note }}</td>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>


    <div class="card">
        <div class="card-header">
            <h6 class="card-title mb-0">
                Customer Loan Payment History
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Title')</th>
                            <th>@lang('Payment Method')</th>
                            <th>@lang('Account')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('Note')</th>
                            <th>@lang('Entry User')</th>

                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customerloanpayments as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.customerloanpayment.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $loop->iteration }} </td>
                                <td> {{ $item->date }}</td>
                                <td class="text-start"> {{ optional($item->officialloan)->title }} </td>
                                <td> {{ optional($item->paymentmethod)->name }} </td>
                                <td> {{ optional($item->account)->title }} </td>
                                <td> {{ (number_format($item->amount, 2, '.', ',')) }}</td>
                                <td> {{ $item->note }}</td>
                                <td> {{ optional($item->entryuser)->name }}</td>

                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage) }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="6">@lang('Total')</th>
                            <th>{{ (number_format($customerloanpayments->sum('amount'), 2, '.', ',')) }}</th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table><!-- table end -->
            </div>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
