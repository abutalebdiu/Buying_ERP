@extends('admin.layouts.app', ['title' => 'GRN Details'])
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
                        <h5 class="erp-title">@lang('GRN Details')</h5>
                        <div class="erp-sub">#{{ $grn->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.grn.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('GRNs')</a>
                    @if (adminCan('admin.grn.edit') && ! $grn->record_locked)
                        <a href="{{ route('admin.grn.edit', $grn->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.grn.destroy') && ! $grn->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.grn.destroy', $grn->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Warehouse')</dt>
                        <dd>{{ collect([optional($grn->warehouse)->code, optional($grn->warehouse)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Supplier')</dt>
                        <dd>{{ collect([optional($grn->supplier)->code, optional($grn->supplier)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Purchase')</dt>
                        <dd>{{ $grn->purchase?->pid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Material Booking')</dt>
                        <dd>{{ $grn->materialBooking?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Received On')</dt>
                        <dd>{{ optional($grn->received_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Supplier Challan No.')</dt>
                        <dd>{{ $grn->challan_no }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($grn->remarks)) !!}</dd>
                    </div>
                    @isset($grn->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($grn->status) }}">{{ $grn->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($grn->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($grn, 'entryuser')) @lang('by') {{ optional($grn->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($grn->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($grn, 'edituser') && $grn->edit_id) @lang('by') {{ optional($grn->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.inventory.partials.grn-summary', ['item' => $grn])
        @include('admin.partials.erp-related', [
            'title' => 'GRN Lines',
            'route' => 'grnline',
            'rows' => $related['grn_lines'] ?? collect(),
            'addQuery' => ['grn_id' => $grn->id],
            'locked' => (bool) (method_exists($grn, 'childLocked') ? $grn->childLocked('grn_lines') : $grn->children_locked),
            'columns' => [
                'Product' => fn ($r) => collect([optional($r->product)->code, optional($r->product)->name])->filter()->implode(' - '),
                'Colour' => fn ($r) => collect([optional($r->color)->code, optional($r->color)->name])->filter()->implode(' - '),
                'Lot' => fn ($r) => $r->lot?->code,
                'Bin' => fn ($r) => $r->bin?->code,
                'Qty' => fn ($r) => \App\Lib\ErpFormat::number($r->qty, 3, 2),
                'Unit' => fn ($r) => collect([optional($r->uom)->code, optional($r->uom)->name])->filter()->implode(' - '),
                'Unit Cost (BDT)' => fn ($r) => \App\Lib\ErpFormat::number($r->unit_cost, 4, 2),
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Bill Matches',
            'route' => 'invoicematch',
            'rows' => $related['invoice_matches'] ?? collect(),
            'addQuery' => ['grn_id' => $grn->id],
            'locked' => (bool) (method_exists($grn, 'childLocked') ? $grn->childLocked('invoice_matches') : $grn->children_locked),
            'columns' => [
                'Supplier Bill No.' => fn ($r) => $r->bill_no,
                'Bill Date' => fn ($r) => optional($r->bill_on)->format('d M Y'),
                'Bill Amount (BDT)' => fn ($r) => \App\Lib\ErpFormat::number($r->bill_amount, 4, 2),
                'GRN Value (BDT)' => fn ($r) => \App\Lib\ErpFormat::number($r->grn_value, 4, 2),
                'Difference (BDT)' => fn ($r) => \App\Lib\ErpFormat::number($r->difference, 4, 2),
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'grn', 'record' => $grn])
@endsection
