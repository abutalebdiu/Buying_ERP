@extends('admin.layouts.app', ['title' => 'Season Details'])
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
                        <h5 class="erp-title">@lang('Season Details')</h5>
                        <div class="erp-sub">#{{ $season->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.season.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Seasons')</a>
                    @if (adminCan('admin.season.edit'))
                        <a href="{{ route('admin.season.edit', $season->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.season.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.season.destroy', $season->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $season->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $season->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Year')</dt>
                        <dd>{{ $season->year }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Starts On')</dt>
                        <dd>{{ optional($season->starts_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ends On')</dt>
                        <dd>{{ optional($season->ends_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($season->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($season->status) }}">{{ $season->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($season->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($season, 'entryuser')) @lang('by') {{ optional($season->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($season->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($season, 'edituser') && $season->edit_id) @lang('by') {{ optional($season->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
