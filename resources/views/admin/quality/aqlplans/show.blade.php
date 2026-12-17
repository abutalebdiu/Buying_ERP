@extends('admin.layouts.app', ['title' => 'AQL Plan Details'])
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
                        <h5 class="erp-title">@lang('AQL Plan Details')</h5>
                        <div class="erp-sub">#{{ $aqlplan->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.aqlplan.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('AQL Plans')</a>
                    @if (adminCan('admin.aqlplan.edit') && ! $aqlplan->record_locked)
                        <a href="{{ route('admin.aqlplan.edit', $aqlplan->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.aqlplan.destroy') && ! $aqlplan->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.aqlplan.destroy', $aqlplan->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $aqlplan->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Inspection Level')</dt>
                        <dd>{{ ['I' => 'General I', 'II' => 'General II', 'III' => 'General III', 'S-1' => 'Special S-1', 'S-2' => 'Special S-2', 'S-3' => 'Special S-3', 'S-4' => 'Special S-4'][$aqlplan->inspection_level ?? ''] ?? $aqlplan->inspection_level }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Critical AQL')</dt>
                        <dd>{{ \App\Support\Qc::aqlLabel($aqlplan->aql_critical) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Major AQL')</dt>
                        <dd>{{ \App\Support\Qc::aqlLabel($aqlplan->aql_major) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Minor AQL')</dt>
                        <dd>{{ \App\Support\Qc::aqlLabel($aqlplan->aql_minor) }}</dd>
                    </div>
                    @isset($aqlplan->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($aqlplan->status) }}">{{ $aqlplan->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($aqlplan->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($aqlplan, 'entryuser')) @lang('by') {{ optional($aqlplan->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($aqlplan->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($aqlplan, 'edituser') && $aqlplan->edit_id) @lang('by') {{ optional($aqlplan->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.quality.partials.aql-preview', ['item' => $aqlplan])
    </div>
@endsection
