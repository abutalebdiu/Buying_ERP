@extends('admin.layouts.app', ['title' => 'Conveyance Allowance Detail'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">Conveyance Allowance Detail</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.conveyanceallowance.create') }}" class="btn btn-outline-primary btn-sm "> <i
                        class="bi bi-plus"></i> Add New Conveyance Allowance</a>
                <a href="{{ route('admin.conveyanceallowance.index') }}"
                    class="btn btn-outline-primary btn-sm  me-2"> <i class="bi bi-list"></i> Conveyance Allowance
                    List</a>


                <a href="#" class="btn btn-sm btn-outline-success  me-2" data-bs-toggle="modal"
                    data-bs-target="#CAPayment">
                    <i class="fa fa-money-bill"></i> @lang('Make Payment')
                </a>



                <div class="modal fade" id="CAPayment" tabindex="-1" aria-labelledby="exampleModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <form action="{{ route('admin.conveyanceallowancepayment.store') }}" method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="conveyance_allowance_id" value="{{ $conveyanceallowance->id }}">
                            <input type="hidden" name="employee_id" value="{{ $conveyanceallowance->employee_id }}">
                            <input type="hidden" name="month_id" value="{{ $conveyanceallowance->month_id }}">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="exampleModalLabel">@lang('Conveyance Allowance Payment')</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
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
                                                <select name="account_id" id="account_id"
                                                    class="form-select js-account-select" data-selected="" required>
                                                    <option value="">@lang('Select Account')</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <div class="py-2 form-group">
                                                <label  for="amount" class="form-label">@lang('Amount') <span
                                                        class="text-danger">*</span> </label>
                                                <input id="amount" type="text" value="" name="amount" class="form-control"
                                                    required>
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
                                    <input type="submit" class="btn btn-primary "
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
                </div>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-hover">
                <tbody>
                    <tr>
                        <th>Employee Name</th>
                        <td>{{ optional($conveyanceallowance->employee)->name }}</td>
                        <th>Date</th>
                        <td>{{ Date('d-m-Y', strtotime($conveyanceallowance->date)) }}</td>
                    </tr>
                    <tr>
                        <th>Month</th>
                        <td> {{ optional($conveyanceallowance->month)->name }} </td>
                        <th>Year</th>
                        <td> {{ optional($conveyanceallowance->year)->name }} </td>
                    </tr>
                    <tr>
                        <th>Amount</th>
                        <td> {{ number_format($conveyanceallowance->amount, 2, '.', ',') }}</td>
                        <th>Status</th>
                        <td><span
                                class="btn btn-{{ statusButton($conveyanceallowance->status) }} btn-sm">{{ $conveyanceallowance->status }}</span>
                        </td>
                    </tr>
                    <tr>
                        <th>Note</th>
                        <td colspan="3">{{ $conveyanceallowance->note }}</td>
                    </tr>
                </tbody>
            </table>

        </div>
    </div>


    <div class="card">
        <div class="card-header">
            <h6 class="card-title mb-0">
                Conveyance Allowance Payment
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('SL')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Employee Name')</th>
                            <th>@lang('Payment Method')</th>
                            <th>@lang('Account')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('Note')</th>
                            <th>@lang('Entry User')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($conveyanceallowance->conveyanceallowancepayment as $item)
                            <tr>
                                <td> {{ $loop->iteration }} </td>
                                <td> {{ $item->date }}</td>
                                <td> {{ optional($item->employee)->name }} </td>
                                <td> {{ optional($item->paymentmethod)->name }} </td>
                                <td> {{ optional($item->account)->title }} </td>
                                <td> {{  (number_format($item->amount, 2, '.', ',')) }}</td>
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
                            <th colspan="5">@lang('Total')</th>
                            <th>{{  (number_format($conveyanceallowance->conveyanceallowancepayment->sum('amount'), 2, '.', ',')) }}</th>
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
