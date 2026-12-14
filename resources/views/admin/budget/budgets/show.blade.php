@extends('admin.layouts.app', ['title' => 'Budget Details'])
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
                        <h5 class="erp-title">@lang('Budget Details')</h5>
                        <div class="erp-sub">#{{ $budget->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.budget.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Budgets')</a>
                    @if (adminCan('admin.budget.edit') && ! $budget->record_locked)
                        <a href="{{ route('admin.budget.edit', $budget->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.budget.destroy') && ! $budget->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.budget.destroy', $budget->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Financial Year')</dt>
                        <dd>{{ optional($budget->financialYear)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Branch (blank: whole company)')</dt>
                        <dd>{{ collect([optional($budget->branch)->code, optional($budget->branch)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Cost Center / Department (blank: all)')</dt>
                        <dd>{{ collect([optional($budget->costCenter)->code, optional($budget->costCenter)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Budget Name')</dt>
                        <dd>{{ $budget->name }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($budget->remarks)) !!}</dd>
                    </div>
                    @isset($budget->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($budget->status) }}">{{ $budget->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($budget->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($budget, 'entryuser')) @lang('by') {{ optional($budget->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($budget->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($budget, 'edituser') && $budget->edit_id) @lang('by') {{ optional($budget->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.budget.partials.budget-grid', ['item' => $budget])
    </div>
@endsection
