@extends('admin.layouts.app', ['title' => 'Kpi Target Details'])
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
                        <h5 class="erp-title">@lang('Kpi Target Details')</h5>
                        <div class="erp-sub">#{{ $kpitarget->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.kpitarget.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Kpi Targets')</a>
                    @if (adminCan('admin.kpitarget.edit') && ! $kpitarget->record_locked)
                        <a href="{{ route('admin.kpitarget.edit', $kpitarget->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.kpitarget.destroy') && ! $kpitarget->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.kpitarget.destroy', $kpitarget->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('KPI')</dt>
                        <dd>{{ \App\Support\Board::kpiLabel($kpitarget->kpi_code) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Branch (blank: whole company)')</dt>
                        <dd>{{ collect([optional($kpitarget->branch)->code, optional($kpitarget->branch)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Period')</dt>
                        <dd>{{ $kpitarget->period }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Target')</dt>
                        <dd>{{ \App\Support\Board::show(\App\Support\Board::KPIS[$kpitarget->kpi_code ?? ''][1] ?? 'money', $kpitarget->target) }}</dd>
                    </div>
                    @isset($kpitarget->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($kpitarget->status) }}">{{ $kpitarget->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($kpitarget->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($kpitarget, 'entryuser')) @lang('by') {{ optional($kpitarget->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($kpitarget->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($kpitarget, 'edituser') && $kpitarget->edit_id) @lang('by') {{ optional($kpitarget->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
