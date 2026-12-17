@extends('admin.layouts.app', ['title' => 'Asset Category Details'])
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
                        <h5 class="erp-title">@lang('Asset Category Details')</h5>
                        <div class="erp-sub">#{{ $assetcategory->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.assetcategory.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Asset Categories')</a>
                    @if (adminCan('admin.assetcategory.edit'))
                        <a href="{{ route('admin.assetcategory.edit', $assetcategory->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.assetcategory.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.assetcategory.destroy', $assetcategory->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $assetcategory->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Depreciation Method')</dt>
                        <dd>{{ ['straight_line' => 'Straight line', 'reducing_balance' => 'Reducing balance'][$assetcategory->depreciation_method ?? ''] ?? $assetcategory->depreciation_method }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($assetcategory->rate, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Useful Life')</dt>
                        <dd>{{ $assetcategory->useful_life }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ledger Account')</dt>
                        <dd>{{ collect([optional($assetcategory->ledgerAccount)->code, optional($assetcategory->ledgerAccount)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    @isset($assetcategory->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($assetcategory->status) }}">{{ $assetcategory->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($assetcategory->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($assetcategory, 'entryuser')) @lang('by') {{ optional($assetcategory->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($assetcategory->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($assetcategory, 'edituser') && $assetcategory->edit_id) @lang('by') {{ optional($assetcategory->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
