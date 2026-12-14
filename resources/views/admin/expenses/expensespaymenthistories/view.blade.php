@extends('admin.layouts.app', ['title' => 'Expense Payment History'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Expense Payment History')</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.expense.index') }}" class="btn btn-primary btn-sm "><i
                        class="fa fa-list"></i> @lang('Expense List')</a>
                </div>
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
    </div>
@endsection

@include('admin.partials.select2_init')
