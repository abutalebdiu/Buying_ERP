@extends('admin.layouts.app', ['title' => 'Export Money Details'])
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
                        <h5 class="erp-title">@lang('Export Money Details')</h5>
                        <div class="erp-sub">#{{ $realization->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.realization.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Export Money Received')</a>
                    @if (adminCan('admin.realization.edit') && ! $realization->record_locked)
                        <a href="{{ route('admin.realization.edit', $realization->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.realization.destroy') && ! $realization->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.realization.destroy', $realization->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commercial Invoice')</dt>
                        <dd>{{ $realization->commercialInvoice?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Credited to Account')</dt>
                        <dd>{{ optional($realization->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Value Date')</dt>
                        <dd>{{ optional($realization->value_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($realization->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Money Received')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($realization->realized_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Short (written off)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($realization->short_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Why Short')</dt>
                        <dd>{!! nl2br(e($realization->short_reason)) !!}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank Charges')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($realization->bank_charges, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('PRC No.')</dt>
                        <dd>{{ $realization->prc_no }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($realization->remarks)) !!}</dd>
                    </div>
                    @isset($realization->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($realization->status) }}">{{ $realization->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($realization->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($realization, 'entryuser')) @lang('by') {{ optional($realization->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($realization->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($realization, 'edituser') && $realization->edit_id) @lang('by') {{ optional($realization->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.realization.partials.realization-summary', ['item' => $realization])
        @include('admin.partials.erp-related', [
            'title' => 'Money Shared Out',
            'route' => 'realizationdistribution',
            'rows' => $related['realization_distributions'] ?? collect(),
            'addQuery' => ['realization_id' => $realization->id],
            'locked' => (bool) (method_exists($realization, 'childLocked') ? $realization->childLocked('realization_distributions') : $realization->children_locked),
            'addable' => ! method_exists($realization, 'childAddable') || $realization->childAddable('realization_distributions'),
            'columns' => [
                'Goes To' => fn ($r) => __(\App\Support\Income::DIST_HEADS[$r->head ?? ''] ?? (string) $r->head),
                'Settles' => fn ($r) => $r->reference_label,
                'Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'In BDT' => fn ($r) => \App\Lib\ErpFormat::number($r->base_amount, 2, 2),
                'Bank Account' => fn ($r) => optional($r->account)->title,
                'Remarks' => fn ($r) => $r->remarks,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Factory Payables',
            'route' => 'factorypayable',
            'rows' => $related['factory_payables'] ?? collect(),
            'addQuery' => ['realization_id' => $realization->id],
            'locked' => (bool) (method_exists($realization, 'childLocked') ? $realization->childLocked('factory_payables') : $realization->children_locked),
            'addable' => ! method_exists($realization, 'childAddable') || $realization->childAddable('factory_payables'),
            'columns' => [
                'Ref.' => fn ($r) => $r->code,
                'Factory' => fn ($r) => collect([optional($r->factory)->code, optional($r->factory)->company_name])->filter()->implode(' - '),
                'Order' => fn ($r) => $r->order?->oid,
                'Currency' => fn ($r) => $r->currency?->code,
                'Owed to Factory' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Paid Direct' => fn ($r) => \App\Lib\ErpFormat::number($r->paid_amount, 4, 2),
                'Due Date' => fn ($r) => optional($r->due_on)->format('d M Y'),
                'Paid On' => fn ($r) => optional($r->paid_on)->format('d M Y'),
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
@endsection
