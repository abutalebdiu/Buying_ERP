@extends('admin.layouts.app', ['title' => 'Inspection Defect Details'])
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
                        <h5 class="erp-title">@lang('Inspection Defect Details')</h5>
                        <div class="erp-sub">#{{ $inspectiondefect->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.inspectiondefect.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Inspection Defects')</a>
                    @if (adminCan('admin.inspectiondefect.edit') && ! $inspectiondefect->record_locked)
                        <a href="{{ route('admin.inspectiondefect.edit', $inspectiondefect->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.inspectiondefect.destroy') && ! $inspectiondefect->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.inspectiondefect.destroy', $inspectiondefect->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Inspection')</dt>
                        <dd>{{ optional($inspectiondefect->inspection)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Defect')</dt>
                        <dd>{{ collect([optional($inspectiondefect->defectCode)->code, optional($inspectiondefect->defectCode)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Severity')</dt>
                        <dd>{{ ['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor'][$inspectiondefect->severity ?? ''] ?? $inspectiondefect->severity }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Found')</dt>
                        <dd>{{ $inspectiondefect->qty }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Remark')</dt>
                        <dd>{{ $inspectiondefect->remark }}</dd>
                    </div>
                    @isset($inspectiondefect->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($inspectiondefect->status) }}">{{ $inspectiondefect->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($inspectiondefect->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($inspectiondefect, 'entryuser')) @lang('by') {{ optional($inspectiondefect->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($inspectiondefect->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($inspectiondefect, 'edituser') && $inspectiondefect->edit_id) @lang('by') {{ optional($inspectiondefect->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
