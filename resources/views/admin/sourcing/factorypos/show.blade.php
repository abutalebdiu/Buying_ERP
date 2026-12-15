@extends('admin.layouts.app', ['title' => 'Factory PO Details'])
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
                        <h5 class="erp-title">@lang('Factory PO Details')</h5>
                        <div class="erp-sub">#{{ $factorypo->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.factorypo.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Factory POs')</a>
                    @if (adminCan('admin.factorypo.edit'))
                        <a href="{{ route('admin.factorypo.edit', $factorypo->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.factorypo.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.factorypo.destroy', $factorypo->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('PO No.')</dt>
                        <dd>{{ $factorypo->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $factorypo->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($factorypo->factory)->code, optional($factorypo->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('PO Date')</dt>
                        <dd>{{ optional($factorypo->po_date)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $factorypo->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($factorypo->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ex-Factory By')</dt>
                        <dd>{{ optional($factorypo->ship_on)->format('d M Y') }}</dd>
                    </div>
                    @if ($factorypo->stage !== 'draft')
                        <div class="col-12 col-md-4">
                            <dt>@lang('Factory Answer')</dt>
                            <dd>
                                @if ($factorypo->factory_answer === 'accepted')
                                    <span class="badge bg-success">@lang('Accepted')</span> {{ \Carbon\Carbon::parse($factorypo->factory_answer_at)->format('d M Y h:i A') }}
                                @elseif ($factorypo->factory_answer === 'declined')
                                    <span class="badge bg-danger">@lang('Declined')</span> {{ \Carbon\Carbon::parse($factorypo->factory_answer_at)->format('d M Y h:i A') }}
                                    <div class="small">{{ $factorypo->factory_answer_note }}</div>
                                @else
                                    <span class="text-muted">@lang('No answer yet (factory portal)')</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                    @isset($factorypo->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($factorypo->status) }}">{{ $factorypo->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($factorypo->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($factorypo, 'entryuser')) @lang('by') {{ optional($factorypo->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($factorypo->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($factorypo, 'edituser') && $factorypo->edit_id) @lang('by') {{ optional($factorypo->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.sourcing.partials.po-summary', ['item' => $factorypo])
        @include('admin.partials.erp-related', [
            'title' => 'Factory PO Lines',
            'route' => 'factorypoline',
            'rows' => $related['factory_po_lines'] ?? collect(),
            'addQuery' => ['factory_po_id' => $factorypo->id],
            'locked' => (bool) $factorypo->children_locked,
            'columns' => [
                'Order Line' => fn ($r) => \App\Support\Sourcing::lineLabel($r->order_detail_id, false),
                'Qty' => fn ($r) => \App\Lib\ErpFormat::number($r->qty, 3, 2),
                'Price / pc' => fn ($r) => \App\Lib\ErpFormat::number($r->price, 4, 2),
                'Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'factorypo', 'record' => $factorypo])
@endsection
