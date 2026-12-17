@extends('admin.layouts.app', ['title' => 'Permit Details'])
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
                        <h5 class="erp-title">@lang('Permit Details')</h5>
                        <div class="erp-sub">#{{ $permit->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.permit.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Permits')</a>
                    @if (adminCan('admin.permit.edit') && ! $permit->record_locked)
                        <a href="{{ route('admin.permit.edit', $permit->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.permit.destroy') && ! $permit->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.permit.destroy', $permit->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Permit')</dt>
                        <dd>{{ __(\App\Support\Export::PERMIT_TYPES[$permit->permit_type ?? ''] ?? (string) $permit->permit_type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Permit No.')</dt>
                        <dd>{{ $permit->number }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('For')</dt>
                        <dd>{{ __(\App\Support\Export::PERMIT_FOR[$permit->related_type ?? ''] ?? (string) $permit->related_type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Record')</dt>
                        <dd>{{ $permit->target_label }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Issued On')</dt>
                        <dd>{{ optional($permit->issued_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expires On')</dt>
                        <dd>{{ optional($permit->expires_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($permit->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($permit->status) }}">{{ $permit->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($permit->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($permit, 'entryuser')) @lang('by') {{ optional($permit->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($permit->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($permit, 'edituser') && $permit->edit_id) @lang('by') {{ optional($permit->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'permit', 'record' => $permit])
@endsection
