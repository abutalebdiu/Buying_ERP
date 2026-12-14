@extends('admin.layouts.app', ['title' => 'Buyer Visit Expense Details'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-card-text"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Buyer Visit Expense Details')</h5>
                        <div class="erp-sub">#{{ $buyervisitexpense->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.buyervisitexpense.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Buyer Visit Expenses')</a>
                    @if (adminCan('admin.buyervisitexpense.edit'))
                        <a href="{{ route('admin.buyervisitexpense.edit', $buyervisitexpense->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.buyervisitexpense.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.buyervisitexpense.destroy', $buyervisitexpense->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer Visit')</dt>
                        <dd>{{ $buyervisitexpense->buyer_visit_id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expense Category')</dt>
                        <dd>{{ optional($buyervisitexpense->expenseCategory)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Vendor')</dt>
                        <dd>{{ collect([optional($buyervisitexpense->vendor)->code, optional($buyervisitexpense->vendor)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Spent On')</dt>
                        <dd>{{ optional($buyervisitexpense->spent_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($buyervisitexpense->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ collect([optional($buyervisitexpense->currency)->code, optional($buyervisitexpense->currency)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($buyervisitexpense->exchange_rate, 6, 2) }}</dd>
                    </div>
                    @isset($buyervisitexpense->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($buyervisitexpense->status) }}">{{ $buyervisitexpense->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($buyervisitexpense->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyervisitexpense, 'entryuser')) @lang('by') {{ optional($buyervisitexpense->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($buyervisitexpense->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyervisitexpense, 'edituser') && $buyervisitexpense->edit_id) @lang('by') {{ optional($buyervisitexpense->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
