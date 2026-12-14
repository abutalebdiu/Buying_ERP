@extends('admin.layouts.app', ['title' => 'Party Bank Account Details'])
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
                        <h5 class="erp-title">@lang('Party Bank Account Details')</h5>
                        <div class="erp-sub">#{{ $partybankaccount->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.partybankaccount.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Party Bank Accounts')</a>
                    @if (adminCan('admin.partybankaccount.edit'))
                        <a href="{{ route('admin.partybankaccount.edit', $partybankaccount->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.partybankaccount.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.partybankaccount.destroy', $partybankaccount->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Party')</dt>
                        <dd>{{ collect([optional($partybankaccount->user)->code, optional($partybankaccount->user)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank Name')</dt>
                        <dd>{{ $partybankaccount->bank_name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Branch Name')</dt>
                        <dd>{{ $partybankaccount->branch_name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Account Name')</dt>
                        <dd>{{ $partybankaccount->account_name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Account No.')</dt>
                        <dd>{{ $partybankaccount->account_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('SWIFT')</dt>
                        <dd>{{ $partybankaccount->swift }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ collect([optional($partybankaccount->currency)->code, optional($partybankaccount->currency)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    @isset($partybankaccount->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($partybankaccount->status) }}">{{ $partybankaccount->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($partybankaccount->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($partybankaccount, 'entryuser')) @lang('by') {{ optional($partybankaccount->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($partybankaccount->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($partybankaccount, 'edituser') && $partybankaccount->edit_id) @lang('by') {{ optional($partybankaccount->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
