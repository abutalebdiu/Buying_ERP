@extends('admin.layouts.app', ['title' => 'Tech Pack Details'])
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
                        <h5 class="erp-title">@lang('Tech Pack Details')</h5>
                        <div class="erp-sub">#{{ $techpack->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.techpack.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Tech Packs')</a>
                    @if (adminCan('admin.techpack.edit'))
                        <a href="{{ route('admin.techpack.edit', $techpack->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.techpack.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.techpack.destroy', $techpack->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($techpack->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Version')</dt>
                        <dd>{{ $techpack->version }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Received On')</dt>
                        <dd>{{ optional($techpack->received_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Note')</dt>
                        <dd>{!! nl2br(e($techpack->note)) !!}</dd>
                    </div>
                    @isset($techpack->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($techpack->status) }}">{{ $techpack->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($techpack->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($techpack, 'entryuser')) @lang('by') {{ optional($techpack->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($techpack->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($techpack, 'edituser') && $techpack->edit_id) @lang('by') {{ optional($techpack->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'techpack', 'record' => $techpack])
@endsection
