@extends('admin.layouts.app', ['title' => 'Lot Details'])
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
                        <h5 class="erp-title">@lang('Lot Details')</h5>
                        <div class="erp-sub">#{{ $lot->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.lot.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Lots')</a>
                    @if (adminCan('admin.lot.edit') && ! $lot->record_locked)
                        <a href="{{ route('admin.lot.edit', $lot->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.lot.destroy') && ! $lot->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.lot.destroy', $lot->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product')</dt>
                        <dd>{{ collect([optional($lot->product)->code, optional($lot->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Lot No.')</dt>
                        <dd>{{ $lot->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Received On')</dt>
                        <dd>{{ optional($lot->received_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expires On')</dt>
                        <dd>{{ optional($lot->expires_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($lot->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($lot->status) }}">{{ $lot->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($lot->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($lot, 'entryuser')) @lang('by') {{ optional($lot->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($lot->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($lot, 'edituser') && $lot->edit_id) @lang('by') {{ optional($lot->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
