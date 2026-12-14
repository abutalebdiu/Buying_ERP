@extends('admin.layouts.app', ['title' => 'Post Costing Details'])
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
                        <h5 class="erp-title">@lang('Post Costing Details')</h5>
                        <div class="erp-sub">#{{ $postcosting->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.postcosting.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Post Costing')</a>
                    @if (adminCan('admin.postcosting.edit') && ! $postcosting->record_locked)
                        <a href="{{ route('admin.postcosting.edit', $postcosting->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.postcosting.destroy') && ! $postcosting->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.postcosting.destroy', $postcosting->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $postcosting->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Cost Head')</dt>
                        <dd>{{ $postcosting->costHead?->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Planned (cost sheet)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($postcosting->planned, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Actual')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($postcosting->actual, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $postcosting->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($postcosting->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($postcosting->remarks)) !!}</dd>
                    </div>
                    @isset($postcosting->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($postcosting->status) }}">{{ $postcosting->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($postcosting->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($postcosting, 'entryuser')) @lang('by') {{ optional($postcosting->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($postcosting->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($postcosting, 'edituser') && $postcosting->edit_id) @lang('by') {{ optional($postcosting->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
