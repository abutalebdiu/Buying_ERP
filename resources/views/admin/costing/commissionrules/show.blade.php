@extends('admin.layouts.app', ['title' => 'Commission Rule Details'])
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
                        <h5 class="erp-title">@lang('Commission Rule Details')</h5>
                        <div class="erp-sub">#{{ $commissionrule->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.commissionrule.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Commission Rules')</a>
                    @if (adminCan('admin.commissionrule.edit'))
                        <a href="{{ route('admin.commissionrule.edit', $commissionrule->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.commissionrule.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.commissionrule.destroy', $commissionrule->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commission Agreement')</dt>
                        <dd>{{ optional($commissionrule->commissionAgreement)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Scope')</dt>
                        <dd>{{ ['all' => 'Whole agreement', 'product_category' => 'Product category', 'style' => 'Style'][$commissionrule->scope ?? ''] ?? $commissionrule->scope }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Applies To')</dt>
                        <dd>{{ $commissionrule->scope_label }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Basis')</dt>
                        <dd>{{ ['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'][$commissionrule->basis ?? ''] ?? $commissionrule->basis }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($commissionrule->rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('From Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($commissionrule->min_qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Priority')</dt>
                        <dd>{{ $commissionrule->priority }}</dd>
                    </div>
                    @isset($commissionrule->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($commissionrule->status) }}">{{ $commissionrule->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($commissionrule->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionrule, 'entryuser')) @lang('by') {{ optional($commissionrule->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($commissionrule->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionrule, 'edituser') && $commissionrule->edit_id) @lang('by') {{ optional($commissionrule->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
