@extends('admin.layouts.app', ['title' => 'Delay Reason Details'])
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
                        <h5 class="erp-title">@lang('Delay Reason Details')</h5>
                        <div class="erp-sub">#{{ $delayreason->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.delayreason.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Delay Reasons')</a>
                    @if (adminCan('admin.delayreason.edit'))
                        <a href="{{ route('admin.delayreason.edit', $delayreason->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.delayreason.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.delayreason.destroy', $delayreason->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $delayreason->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $delayreason->name }}</dd>
                    </div>
                    @isset($delayreason->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($delayreason->status) }}">{{ $delayreason->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($delayreason->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($delayreason, 'entryuser')) @lang('by') {{ optional($delayreason->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($delayreason->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($delayreason, 'edituser') && $delayreason->edit_id) @lang('by') {{ optional($delayreason->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
