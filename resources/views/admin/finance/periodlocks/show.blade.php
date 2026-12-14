@extends('admin.layouts.app', ['title' => 'Month Lock Details'])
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
                        <h5 class="erp-title">@lang('Month Lock Details')</h5>
                        <div class="erp-sub">#{{ $periodlock->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.periodlock.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Month Locks')</a>
                    @if (adminCan('admin.periodlock.edit') && ! $periodlock->record_locked)
                        <a href="{{ route('admin.periodlock.edit', $periodlock->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.periodlock.destroy') && ! $periodlock->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.periodlock.destroy', $periodlock->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Financial Year')</dt>
                        <dd>{{ $periodlock->financialYear?->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Month')</dt>
                        <dd>{{ date('F', mktime(0, 0, 0, (int) $periodlock->month, 1)) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Why Locked')</dt>
                        <dd>{!! nl2br(e($periodlock->remarks)) !!}</dd>
                    </div>
                    @isset($periodlock->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($periodlock->status) }}">{{ $periodlock->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($periodlock->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($periodlock, 'entryuser')) @lang('by') {{ optional($periodlock->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($periodlock->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($periodlock, 'edituser') && $periodlock->edit_id) @lang('by') {{ optional($periodlock->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
