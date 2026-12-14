@extends('admin.layouts.app', ['title' => 'Bin Details'])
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
                        <h5 class="erp-title">@lang('Bin Details')</h5>
                        <div class="erp-sub">#{{ $bin->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.bin.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Bins')</a>
                    @if (adminCan('admin.bin.edit') && ! $bin->record_locked)
                        <a href="{{ route('admin.bin.edit', $bin->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.bin.destroy') && ! $bin->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.bin.destroy', $bin->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Warehouse')</dt>
                        <dd>{{ collect([optional($bin->warehouse)->code, optional($bin->warehouse)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bin Code')</dt>
                        <dd>{{ $bin->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bin Name')</dt>
                        <dd>{{ $bin->name }}</dd>
                    </div>
                    @isset($bin->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($bin->status) }}">{{ $bin->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($bin->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($bin, 'entryuser')) @lang('by') {{ optional($bin->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($bin->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($bin, 'edituser') && $bin->edit_id) @lang('by') {{ optional($bin->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
