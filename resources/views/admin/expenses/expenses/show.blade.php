@extends('admin.layouts.app', ['title' => 'Show Expense'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @push('breadcrumb-plugins')
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.expense.index') }}" class="btn btn-sm btn-outline-primary">@lang('Expense List')</a>
        </div>
    @endpush

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Expense Detail') — {{ $expense->invoice_no }}</h5></div></div>
            <div>
                @if ($expense->approval_status === 'Approved' && $expense->status === 'Unpaid')
                    <a href="{{ route('admin.expense.pay', $expense->id) }}" class="btn btn-sm btn-success ms-2">
                        <i class="fa fa-money-bill"></i> @lang('Pay')
                    </a>
                @endif
                <a href="{{ route('admin.expense.edit', $expense->id) }}" class="btn btn-sm btn-primary ms-2">
                    <i class="fa fa-edit"></i> @lang('Edit')
                </a>
                <a href="{{ route('admin.expense.index') }}" class="btn btn-sm btn-outline-info ms-2">@lang('Back')</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-6">
                    <p class="mb-0">
                        @lang('Voucher No'): {{ $expense->voucher_no }} <br>
                        {{-- The column is `date`. This read $expense->expense_date,
                             which does not exist, so it always printed blank. --}}
                        @lang('Date'): {{ $expense->date }} <br>
                        @lang('Category'): {{ optional($expense->category)->name }} <br>
                        @lang('Order'): {{ optional($expense->order)->invoice_no ?: '—' }} <br>
                        @lang('Total Amount'): {{ number_format($expense->total_amount, 2) }} <br>
                        @lang('Payment Status'):
                        <span class="btn btn-{{ statusButton($expense->status) }} btn-sm">{{ $expense->status }}</span>
                    </p>
                </div>
                <div class="col-12 col-md-6">
                    <p class="mb-0">
                        @lang('Expense By'): {{ $expense->expense_by_name ?: '—' }} <br>
                        @lang('Entry By'): {{ optional($expense->entryuser)->name ?: '—' }} <br>
                        @lang('Approval'):
                        <span class="badge bg-{{ $expense->approval_status === 'Approved' ? 'success' : ($expense->approval_status === 'Pending' ? 'warning' : 'danger') }}">
                            {{ __($expense->approval_status) }}
                        </span>
                        @if ($expense->employee_id)
                            <br>@lang('Submitted by'): {{ optional($expense->employee)->name }}
                        @endif
                        <br>@lang('Note'): {{ $expense->note ?: '—' }}
                    </p>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12">
                    <h5>@lang('Item Detail')</h5>
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>@lang('SL')</th>
                                <th>@lang('Item')</th>
                                <th>@lang('QTY')</th>
                                <th>@lang('Amount')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($expense->expensedetail as $detail)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="text-wrap">{{ $detail->name }}</td>
                                    <td>{{ $detail->qty }}</td>
                                    <td>{{ number_format((float) $detail->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted" colspan="4">@lang('No Data Found')</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">@lang('Total')</th>
                                <th>{{ number_format($expense->total_amount, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12">
                    <h5>@lang('Payment History')</h5>
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>@lang('SL')</th>
                                <th>@lang('Invoice No')</th>
                                <th>@lang('Payment Type')</th>
                                <th>@lang('Payment Method')</th>
                                <th>@lang('Account')</th>
                                <th>@lang('Advance Amount')</th>
                                <th>@lang('Account Amount')</th>
                                <th>@lang('Total Amount')</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- The relation is expensepaymenthistory. This walked
                                 $expense->expensepayment, which resolves to null, and
                                 foreach(null) made the whole page a 500. --}}
                            @forelse($expense->expensepaymenthistory as $item)
                                <tr>
                                    <td> {{ $loop->iteration }} </td>
                                    <td> {{ $item->ex_invoice_no }}</td>
                                    <td> {{ $item->payment_type }}</td>
                                    <td> {{ optional($item->paymentmethod)->name ?: '—' }}</td>
                                    <td> {{ optional($item->account)->title ?: '—' }}</td>
                                    <td> {{ number_format((float) $item->advance_amount, 2) }}</td>
                                    <td> {{ number_format((float) $item->amount, 2) }}</td>
                                    <td> {{ number_format((float) $item->total_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted" colspan="8">@lang('No Data Found')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection
