@extends('admin.layouts.app', ['title' => 'T&A Template Details'])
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
                        <h5 class="erp-title">@lang('T&A Template Details')</h5>
                        <div class="erp-sub">#{{ $tatemplate->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.tatemplate.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('T&A Templates')</a>
                    @if (adminCan('admin.tatemplate.edit'))
                        <a href="{{ route('admin.tatemplate.edit', $tatemplate->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.tatemplate.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.tatemplate.destroy', $tatemplate->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $tatemplate->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Business Model')</dt>
                        <dd>{{ ['agency' => 'Buying house commission', 'direct' => 'Direct export', 'both' => 'Both'][$tatemplate->business_model ?? ''] ?? $tatemplate->business_model }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Lead Time (days)')</dt>
                        <dd>{{ $tatemplate->lead_days }}</dd>
                    </div>
                    @isset($tatemplate->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($tatemplate->status) }}">{{ $tatemplate->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($tatemplate->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($tatemplate, 'entryuser')) @lang('by') {{ optional($tatemplate->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($tatemplate->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($tatemplate, 'edituser') && $tatemplate->edit_id) @lang('by') {{ optional($tatemplate->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.partials.erp-related', [
            'title' => 'T&A Template Tasks',
            'route' => 'tatemplatetask',
            'rows' => $related['ta_template_tasks'] ?? collect(),
            'addQuery' => ['ta_template_id' => $tatemplate->id],
            'columns' => [
                'Name' => fn ($r) => $r->name,
                'Counted From' => fn ($r) => ['order_date' => 'Order date', 'confirmed_on' => 'Order confirmation', 'ex_factory' => 'First ex-factory date'][$r->base ?? ''] ?? $r->base,
                'Days (+ after, - before)' => fn ($r) => $r->offset_days,
                'Role' => fn ($r) => optional($r->role)->name,
                'Sort' => fn ($r) => $r->sort,
            ],
        ])
    </div>
@endsection
