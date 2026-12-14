@extends('admin.layouts.app', ['title' => 'T&A Task Details'])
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
                        <h5 class="erp-title">@lang('T&A Task Details')</h5>
                        <div class="erp-sub">#{{ $tatask->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.tatask.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('T&A Tasks')</a>
                    @if (adminCan('admin.tatask.edit'))
                        <a href="{{ route('admin.tatask.edit', $tatask->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.tatask.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.tatask.destroy', $tatask->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ optional($tatask->order)->id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('T&A Template Task')</dt>
                        <dd>{{ optional($tatask->taTemplateTask)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $tatask->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Planned On')</dt>
                        <dd>{{ optional($tatask->planned_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Done On')</dt>
                        <dd>{{ optional($tatask->actual_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Responsible')</dt>
                        <dd>{{ collect([optional($tatask->responsible)->emp_id, optional($tatask->responsible)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Delay Reason')</dt>
                        <dd>{{ collect([optional($tatask->delayReason)->code, optional($tatask->delayReason)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($tatask->remarks)) !!}</dd>
                    </div>
                    @isset($tatask->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($tatask->status) }}">{{ $tatask->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($tatask->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($tatask, 'entryuser')) @lang('by') {{ optional($tatask->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($tatask->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($tatask, 'edituser') && $tatask->edit_id) @lang('by') {{ optional($tatask->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
