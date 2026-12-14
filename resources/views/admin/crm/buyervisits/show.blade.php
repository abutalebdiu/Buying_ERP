@extends('admin.layouts.app', ['title' => 'Buyer Visit Details'])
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
                        <h5 class="erp-title">@lang('Buyer Visit Details')</h5>
                        <div class="erp-sub">#{{ $buyervisit->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.buyervisit.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Buyer Visits')</a>
                    @if (adminCan('admin.buyervisit.edit'))
                        <a href="{{ route('admin.buyervisit.edit', $buyervisit->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.buyervisit.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.buyervisit.destroy', $buyervisit->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $buyervisit->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($buyervisit->buyer)->code, optional($buyervisit->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Purpose')</dt>
                        <dd>{{ $buyervisit->purpose }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Arrive On')</dt>
                        <dd>{{ optional($buyervisit->arrive_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Leave On')</dt>
                        <dd>{{ optional($buyervisit->leave_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Host')</dt>
                        <dd>{{ optional($buyervisit->host)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Recoverable')</dt>
                        <dd>{{ $buyervisit->recoverable ? __('Yes') : __('No') }}</dd>
                    </div>
                    @isset($buyervisit->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($buyervisit->status) }}">{{ $buyervisit->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($buyervisit->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyervisit, 'entryuser')) @lang('by') {{ optional($buyervisit->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($buyervisit->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyervisit, 'edituser') && $buyervisit->edit_id) @lang('by') {{ optional($buyervisit->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.partials.erp-related', [
            'title' => 'Buyer Visit Members',
            'route' => 'buyervisitmember',
            'rows' => $related['buyer_visit_members'] ?? collect(),
            'addQuery' => ['buyer_visit_id' => $buyervisit->id],
            'columns' => [
                'Name' => fn ($r) => $r->name,
                'Designation' => fn ($r) => $r->designation,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Buyer Visit Expenses',
            'route' => 'buyervisitexpense',
            'rows' => $related['buyer_visit_expenses'] ?? collect(),
            'addQuery' => ['buyer_visit_id' => $buyervisit->id],
            'columns' => [
                'Expense Category' => fn ($r) => optional($r->expenseCategory)->name,
                'Vendor' => fn ($r) => collect([optional($r->vendor)->code, optional($r->vendor)->company_name])->filter()->implode(' - '),
                'Spent On' => fn ($r) => optional($r->spent_on)->format('d M Y'),
                'Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Currency' => fn ($r) => collect([optional($r->currency)->code, optional($r->currency)->name])->filter()->implode(' - '),
                'Exchange Rate' => fn ($r) => \App\Lib\ErpFormat::number($r->exchange_rate, 6, 2),
            ],
        ])
    </div>
@endsection
