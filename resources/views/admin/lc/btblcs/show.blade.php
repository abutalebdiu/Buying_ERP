@extends('admin.layouts.app', ['title' => 'BTB LC Details'])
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
                        <h5 class="erp-title">@lang('BTB LC Details')</h5>
                        <div class="erp-sub">#{{ $btblc->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.btblc.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('BTB LCs')</a>
                    @if (adminCan('admin.btblc.edit') && ! $btblc->record_locked)
                        <a href="{{ route('admin.btblc.edit', $btblc->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.btblc.destroy') && ! $btblc->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.btblc.destroy', $btblc->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('BTB LC No.')</dt>
                        <dd>{{ $btblc->btb_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Master LC')</dt>
                        <dd>{{ $btblc->masterLc?->lc_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sales Contract')</dt>
                        <dd>{{ optional($btblc->salesContract)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Supplier (Beneficiary)')</dt>
                        <dd>{{ collect([optional($btblc->supplier)->code, optional($btblc->supplier)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Our Bank Account')</dt>
                        <dd>{{ optional($btblc->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $btblc->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($btblc->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('BTB Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($btblc->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Margin %')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($btblc->margin_pct, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Opening Date')</dt>
                        <dd>{{ optional($btblc->issued_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expiry Date')</dt>
                        <dd>{{ optional($btblc->expires_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Usance Days')</dt>
                        <dd>{{ $btblc->usance_days }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($btblc->remarks)) !!}</dd>
                    </div>
                    @isset($btblc->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($btblc->status) }}">{{ $btblc->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($btblc->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($btblc, 'entryuser')) @lang('by') {{ optional($btblc->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($btblc->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($btblc, 'edituser') && $btblc->edit_id) @lang('by') {{ optional($btblc->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.lc.partials.btb-summary', ['item' => $btblc])
        @include('admin.partials.erp-related', [
            'title' => 'BTB Acceptances',
            'route' => 'btbacceptance',
            'rows' => $related['btb_acceptances'] ?? collect(),
            'addQuery' => ['btb_lc_id' => $btblc->id],
            'locked' => (bool) (method_exists($btblc, 'childLocked') ? $btblc->childLocked('btb_acceptances') : $btblc->children_locked),
            'addable' => ! method_exists($btblc, 'childAddable') || $btblc->childAddable('btb_acceptances'),
            'columns' => [
                'Supplier Bill No.' => fn ($r) => $r->bill_no,
                'Documents Received' => fn ($r) => optional($r->docs_received_on)->format('d M Y'),
                'Accepted On' => fn ($r) => optional($r->accepted_on)->format('d M Y'),
                'Bill Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Maturity Date' => fn ($r) => optional($r->maturity_on)->format('d M Y'),
                'Paid On' => fn ($r) => optional($r->paid_on)->format('d M Y'),
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'btblc', 'record' => $btblc])
@endsection
