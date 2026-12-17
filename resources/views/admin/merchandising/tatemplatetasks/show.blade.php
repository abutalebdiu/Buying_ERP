@extends('admin.layouts.app', ['title' => 'T&A Template Task Details'])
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
                        <h5 class="erp-title">@lang('T&A Template Task Details')</h5>
                        <div class="erp-sub">#{{ $tatemplatetask->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.tatemplatetask.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('T&A Template Tasks')</a>
                    @if (adminCan('admin.tatemplatetask.edit'))
                        <a href="{{ route('admin.tatemplatetask.edit', $tatemplatetask->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.tatemplatetask.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.tatemplatetask.destroy', $tatemplatetask->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('T&A Template')</dt>
                        <dd>{{ $tatemplatetask->ta_template_id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $tatemplatetask->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Counted From')</dt>
                        <dd>{{ ['order_date' => 'Order date', 'confirmed_on' => 'Order confirmation', 'ex_factory' => 'First ex-factory date'][$tatemplatetask->base ?? ''] ?? $tatemplatetask->base }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Days (+ after, - before)')</dt>
                        <dd>{{ $tatemplatetask->offset_days }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Role')</dt>
                        <dd>{{ optional($tatemplatetask->role)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sort')</dt>
                        <dd>{{ $tatemplatetask->sort }}</dd>
                    </div>
                    @isset($tatemplatetask->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($tatemplatetask->status) }}">{{ $tatemplatetask->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($tatemplatetask->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($tatemplatetask, 'entryuser')) @lang('by') {{ optional($tatemplatetask->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($tatemplatetask->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($tatemplatetask, 'edituser') && $tatemplatetask->edit_id) @lang('by') {{ optional($tatemplatetask->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
