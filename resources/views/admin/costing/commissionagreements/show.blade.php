@extends('admin.layouts.app', ['title' => 'Commission Agreement Details'])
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
                        <h5 class="erp-title">@lang('Commission Agreement Details')</h5>
                        <div class="erp-sub">#{{ $commissionagreement->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.commissionagreement.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Commission Agreements')</a>
                    @if (adminCan('admin.commissionagreement.edit'))
                        <a href="{{ route('admin.commissionagreement.edit', $commissionagreement->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.commissionagreement.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.commissionagreement.destroy', $commissionagreement->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $commissionagreement->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($commissionagreement->buyer)->code, optional($commissionagreement->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($commissionagreement->factory)->code, optional($commissionagreement->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Payer')</dt>
                        <dd>{{ ['buyer' => 'Buyer pays', 'factory' => 'Factory pays'][$commissionagreement->payer ?? ''] ?? $commissionagreement->payer }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Money Path')</dt>
                        <dd>{{ ['pass_through' => 'Full payment through buying house', 'commission_only' => 'Commission only (buyer pays factory direct)'][$commissionagreement->money_path ?? ''] ?? $commissionagreement->money_path }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commission Basis')</dt>
                        <dd>{{ ['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'][$commissionagreement->basis ?? ''] ?? $commissionagreement->basis }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commission Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($commissionagreement->rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $commissionagreement->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Valid From')</dt>
                        <dd>{{ optional($commissionagreement->valid_from)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Valid To')</dt>
                        <dd>{{ optional($commissionagreement->valid_to)->format('d M Y') }}</dd>
                    </div>
                    @isset($commissionagreement->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($commissionagreement->status) }}">{{ $commissionagreement->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($commissionagreement->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionagreement, 'entryuser')) @lang('by') {{ optional($commissionagreement->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($commissionagreement->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionagreement, 'edituser') && $commissionagreement->edit_id) @lang('by') {{ optional($commissionagreement->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.partials.erp-related', [
            'title' => 'Commission Rules',
            'route' => 'commissionrule',
            'rows' => $related['commission_rules'] ?? collect(),
            'addQuery' => ['commission_agreement_id' => $commissionagreement->id],
            'columns' => [
                'Scope' => fn ($r) => ['all' => 'Whole agreement', 'product_category' => 'Product category', 'style' => 'Style'][$r->scope ?? ''] ?? $r->scope,
                'Applies To' => fn ($r) => $r->scope_label,
                'Basis' => fn ($r) => ['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'][$r->basis ?? ''] ?? $r->basis,
                'Rate' => fn ($r) => \App\Lib\ErpFormat::number($r->rate, 6, 2),
                'From Qty' => fn ($r) => \App\Lib\ErpFormat::number($r->min_qty, 3, 2),
                'Priority' => fn ($r) => $r->priority,
            ],
        ])
    </div>
@endsection
