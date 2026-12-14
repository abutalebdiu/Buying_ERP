@extends('admin.layouts.app', ['title' => 'Buyer Visit Member Details'])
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
                        <h5 class="erp-title">@lang('Buyer Visit Member Details')</h5>
                        <div class="erp-sub">#{{ $buyervisitmember->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.buyervisitmember.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Buyer Visit Members')</a>
                    @if (adminCan('admin.buyervisitmember.edit'))
                        <a href="{{ route('admin.buyervisitmember.edit', $buyervisitmember->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.buyervisitmember.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.buyervisitmember.destroy', $buyervisitmember->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer Visit')</dt>
                        <dd>{{ $buyervisitmember->buyer_visit_id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $buyervisitmember->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Designation')</dt>
                        <dd>{{ $buyervisitmember->designation }}</dd>
                    </div>
                    @isset($buyervisitmember->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($buyervisitmember->status) }}">{{ $buyervisitmember->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($buyervisitmember->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyervisitmember, 'entryuser')) @lang('by') {{ optional($buyervisitmember->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($buyervisitmember->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyervisitmember, 'edituser') && $buyervisitmember->edit_id) @lang('by') {{ optional($buyervisitmember->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
