@extends('admin.layouts.app', ['title' => 'Expense Payment History'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Expense Payment History')
                <a href="{{ route('admin.expense.index') }}" class="btn btn-primary btn-sm float-end"><i
                        class="fa fa-list"></i> @lang('Expense List')</a>
            </h6>
        </div>
        <div class="card-body">

            {{-- The date range filters the PARENT expense's date, not this row's
                 created_at — expense_payment_histories has no date column of its
                 own. See ExpensePaymentHistoryController::applyExpenseDateRange(). --}}
            <x-ajax-table :url="route('admin.expensepaymenthistory.index')" id="expensePaymentTable" exports date-range
                          placeholder="Invoice no, voucher, method or account">
                <div class="col">
                    <select class="form-select select2-filter" name="payment_type" aria-label="{{ __('Payment type') }}"
                            data-placeholder="@lang('All Payment Types')">
                        <option value="">@lang('All Payment Types')</option>
                        @foreach (['Account', 'Advanced', 'Both'] as $type)
                            <option value="{{ $type }}" @selected(request('payment_type') === $type)>@lang($type)</option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>
@endsection

@include('admin.partials.select2_init')
