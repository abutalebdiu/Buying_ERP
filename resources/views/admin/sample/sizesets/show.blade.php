@extends('admin.layouts.app', ['title' => 'Size Set Details'])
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
                        <h5 class="erp-title">@lang('Size Set Details')</h5>
                        <div class="erp-sub">#{{ $sizeset->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.sizeset.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Size Sets')</a>
                    @if (adminCan('admin.sizeset.edit'))
                        <a href="{{ route('admin.sizeset.edit', $sizeset->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.sizeset.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.sizeset.destroy', $sizeset->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $sizeset->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($sizeset->buyer)->code, optional($sizeset->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    @isset($sizeset->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($sizeset->status) }}">{{ $sizeset->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($sizeset->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($sizeset, 'entryuser')) @lang('by') {{ optional($sizeset->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($sizeset->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($sizeset, 'edituser') && $sizeset->edit_id) @lang('by') {{ optional($sizeset->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.partials.erp-related', [
            'title' => 'Size Set Items',
            'route' => 'sizesetitem',
            'rows' => $related['size_set_items'] ?? collect(),
            'addQuery' => ['size_set_id' => $sizeset->id],
            'columns' => [
                'Size' => fn ($r) => collect([optional($r->size)->code, optional($r->size)->name])->filter()->implode(' - '),
                'Sort' => fn ($r) => $r->sort,
            ],
        ])
    </div>
@endsection
