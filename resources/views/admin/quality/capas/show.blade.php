@extends('admin.layouts.app', ['title' => 'CAPA Details'])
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
                        <h5 class="erp-title">@lang('CAPA Details')</h5>
                        <div class="erp-sub">#{{ $capa->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.capa.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('CAPAs')</a>
                    @if (adminCan('admin.capa.edit') && ! $capa->record_locked)
                        <a href="{{ route('admin.capa.edit', $capa->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.capa.destroy') && ! $capa->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.capa.destroy', $capa->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Inspection')</dt>
                        <dd>{{ optional($capa->inspection)->code }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Root Cause')</dt>
                        <dd>{!! nl2br(e($capa->root_cause)) !!}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Corrective Action')</dt>
                        <dd>{!! nl2br(e($capa->action)) !!}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Responsible')</dt>
                        <dd>{{ collect([optional($capa->owner)->emp_id, optional($capa->owner)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Due On')</dt>
                        <dd>{{ optional($capa->due_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Closed On')</dt>
                        <dd>{{ optional($capa->closed_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($capa->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($capa->status) }}">{{ $capa->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($capa->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($capa, 'entryuser')) @lang('by') {{ optional($capa->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($capa->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($capa, 'edituser') && $capa->edit_id) @lang('by') {{ optional($capa->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'capa', 'record' => $capa])
@endsection
