@extends('admin.layouts.app', ['title' => 'Integration Log Details'])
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
                        <h5 class="erp-title">@lang('Integration Log Details')</h5>
                        <div class="erp-sub">#{{ $integrationlog->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.integrationlog.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Integration Logs')</a>
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">

                    @isset($integrationlog->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($integrationlog->status) }}">{{ $integrationlog->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($integrationlog->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($integrationlog, 'entryuser')) @lang('by') {{ optional($integrationlog->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($integrationlog->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($integrationlog, 'edituser') && $integrationlog->edit_id) @lang('by') {{ optional($integrationlog->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
