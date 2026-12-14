@extends('admin.layouts.app', ['title' => 'Edit Expense'])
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

    <form action="{{ route('admin.expense.update', $expense->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pencil-square"></i></span><div><h5 class="erp-title">@lang('Edit Expense') — {{ $expense->invoice_no }}</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.expense.show', $expense->id) }}"
                       class="btn btn-sm btn-outline-primary ">@lang('Show')</a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="pb-3 col-md-3">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="voucher_no">@lang('voucher no')</label>
                            <input id="voucher_no" class="form-control" type="text" name="voucher_no" required
                                value="{{ old('voucher_no', $expense->voucher_no) }}">
                        </div>
                    </div>
                    <div class="pb-3 col-12 col-md-3">
                        <label class="form-label" for="category_id">@lang('Category')</label>
                        <select id="category_id" class="form-select select2" name="category_id" data-placeholder="@lang('Select Category')">
                            <option value="">@lang('Select Category')</option>
                            @foreach ($expensecategories as $category)
                                <option value="{{ $category->id }}"
                                    @selected(old('category_id', $expense->category_id) == $category->id)>
                                    {{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pb-3 col-12 col-md-3">
                        <label class="form-label" for="expense_by">@lang('Expense By')</label>
                        <select id="expense_by" class="form-select select2" name="expense_by" data-placeholder="@lang('Select Employee')">
                            <option value="">@lang('Select Employee')</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}"
                                    @selected(old('expense_by', $expense->expense_by) == $employee->id)>
                                    {{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pb-3 col-12 col-md-3">
                        <label class="form-label" for="order_id">@lang('Order')</label>
                        <select id="order_id" class="form-select select2" name="order_id" data-placeholder="@lang('Select Order')">
                            <option value="">@lang('Select Order')</option>
                            @foreach ($orders as $order)
                                <option value="{{ $order->id }}"
                                    @selected(old('order_id', $expense->order_id) == $order->id)>
                                    {{ $order->invoice_no }} - {{ optional($order->customer)->company_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pb-3 col-md-3">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="date">@lang('Expense Date')</label>
                            {{-- The column is `date`. This posted and read
                                 `expense_date`, so the input rendered empty and
                                 then failed its own required rule on every save. --}}
                            <input id="date" type="date" class="form-control" name="date"
                                value="{{ old('date', $expense->date) }}" required>
                        </div>
                    </div>
                </div>

                @include('admin.budget.fields.expense-scope')

                <div class="row mt-4">
                    <div class="col-12">
                        <h6>@lang('Item Detail')</h6>
                    </div>
                </div>

                {{-- The add-row button used to live INSIDE this loop: two line
                     items meant two "+" buttons, and an expense with none had no
                     way to add one at all. It now sits once, below. --}}
                <div class="showmorerow">
                    @foreach ($expense->expensedetail as $detail)
                        <div class="row mt-2 parent_remove">
                            <div class="col-12 offset-md-6 col-md-3">
                                <div class="form-group">
                                    <label class="form-label">@lang('Item')</label>
                                    <input type="text" name="name[]" value="{{ $detail->name }}"
                                        aria-label="{{ __('Item name') }}"
                                        class="form-control name" required>
                                </div>
                            </div>
                            <div class="col-12 col-md-1">
                                <div class="form-group">
                                    <label class="form-label">@lang('Qty')</label>
                                    <input type="text" name="qty[]" value="{{ $detail->qty }}"
                                        aria-label="{{ __('Quantity') }}"
                                        onkeypress="return validateNumber(event)" class="form-control qty" required>
                                </div>
                            </div>
                            <div class="col-12 col-md-1">
                                <div class="form-group">
                                    <label class="form-label">@lang('Amount')</label>
                                    <input type="text" name="amount[]" value="{{ $detail->amount }}"
                                        aria-label="{{ __('Amount') }}"
                                        onkeypress="return validateNumber(event)" class="form-control amount" required>
                                </div>
                            </div>
                            <div class="col-12 col-md-1 text-center">
                                <i class="bi bi-x-lg btn btn-danger btn-sm text-white mt-4 remove_btn"></i>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="row mt-3">
                    <div class="col-12 offset-md-9 col-md-3">
                        <button type="button" class="btn btn-primary btn-sm addnewrow">
                            <i class="bi bi-plus"></i> @lang('Add Item')
                        </button>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12 col-md-2 offset-md-9">
                        <div class="form-group py-2">
                            <label class="form-label" for="total_amount">@lang('Total Amount')</label>
                            <input id="total_amount" type="text" name="total_amount" onkeypress="return validateNumber(event)"
                                value="{{ old('total_amount', $expense->total_amount) }}" id="sumResult"
                                class="form-control">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-group">
                            <label class="form-label" for="note">@lang('Note')</label>
                            <textarea id="note" name="note" class="form-control" rows="3">{{ old('note', $expense->note) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($payment)
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">@lang('How this was paid')</h6>
                </div>
                <div class="card-body">
                    {{-- Read-only on purpose. Account::balance() sums the payment
                         row, so changing the total here restates it automatically —
                         but only when the whole amount came from one account. A
                         cash-advance payment is refused by the controller instead
                         of being silently half-updated. --}}
                    <div class="row">
                        <div class="col-6 col-md-3">
                            <small class="text-muted d-block">@lang('Payment Type')</small>
                            <strong>{{ $payment->payment_type }}</strong>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="text-muted d-block">@lang('Payment Method')</small>
                            <strong>{{ optional($payment->paymentmethod)->name ?: '—' }}</strong>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="text-muted d-block">@lang('Account')</small>
                            <strong>{{ optional($payment->account)->title ?: '—' }}</strong>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="text-muted d-block">@lang('Paid')</small>
                            <strong>{{ number_format((float) $payment->total_amount, 2) }}</strong>
                        </div>
                    </div>
                    @if ($payment->payment_type !== 'Account')
                        <div class="alert alert-warning mt-3 mb-0 py-2">
                            @lang('This expense was paid using a cash advance, so its amount cannot be changed here. Remove it and enter it again.')
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-12">
                        <a href="{{ route('admin.expense.index') }}" class="btn btn-outline-info float-start">@lang('Back')</a>
                        <button type="submit" class="btn btn-primary float-end">@lang('Submit')</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @push('script')
        <script>
            $(document).ready(function() {
                var wrapper = $('.showmorerow');
                var FieldHTML =
                    '<div class="row mt-2 parent_remove">' +
                    '  <div class="col-12 offset-md-6 col-md-3"><div class="form-group">' +
                    '    <input type="text" name="name[]" value="" class="form-control name" required aria-label="{{ __('Item name') }}">' +
                    '  </div></div>' +
                    '  <div class="col-12 col-md-1"><div class="form-group">' +
                    '    <input type="text" name="qty[]" value="" onkeypress="return validateNumber(event)" class="form-control qty" required aria-label="{{ __('Quantity') }}">' +
                    '  </div></div>' +
                    '  <div class="col-12 col-md-1"><div class="form-group">' +
                    '    <input type="text" name="amount[]" value="" onkeypress="return validateNumber(event)" class="form-control amount" required aria-label="{{ __('Amount') }}">' +
                    '  </div></div>' +
                    '  <div class="col-12 col-md-1 text-center">' +
                    '    <i class="bi bi-x-lg btn btn-danger btn-sm text-white remove_btn"></i>' +
                    '  </div>' +
                    '</div>';

                $(document).on('click', '.addnewrow', function() {
                    wrapper.append(FieldHTML);
                });

                $(document).on('click', '.remove_btn', function(e) {
                    e.preventDefault();
                    $(this).closest('.parent_remove').remove();
                    calculateSum(); // the removed row must leave the total too
                });

                $(document).on('input', '.amount', function() {
                    calculateSum();
                });

                function calculateSum() {
                    var sum = 0;
                    $('.amount').each(function() {
                        sum += parseFloat($(this).val()) || 0;
                    });
                    $('#sumResult').val(sum.toFixed(2));
                }
            });
        </script>
    @endpush
    </div>
@endsection

@include('admin.partials.select2_init')
