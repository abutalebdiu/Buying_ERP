@extends('admin.layouts.app', ['title' => 'Inspection Details'])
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
                        <h5 class="erp-title">@lang('Inspection Details')</h5>
                        <div class="erp-sub">#{{ $inspection->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.inspection.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Inspections')</a>
                    @if (adminCan('admin.inspection.edit') && ! $inspection->record_locked)
                        <a href="{{ route('admin.inspection.edit', $inspection->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.inspection.destroy') && ! $inspection->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.inspection.destroy', $inspection->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $inspection->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Delivery')</dt>
                        <dd>{{ \App\Support\Qc::deliveryLabel($inspection->order_delivery_id) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($inspection->factory)->code, optional($inspection->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Type')</dt>
                        <dd>{{ $inspection->type_label }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Inspected On')</dt>
                        <dd>{{ optional($inspection->inspected_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Inspector')</dt>
                        <dd>{{ collect([optional($inspection->inspector)->emp_id, optional($inspection->inspector)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Third-party Inspector')</dt>
                        <dd>{{ collect([optional($inspection->thirdParty)->code, optional($inspection->thirdParty)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('AQL Plan')</dt>
                        <dd>{{ optional($inspection->aqlPlan)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Lot Qty (pcs)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($inspection->lot_qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Inspector Summary')</dt>
                        <dd>{!! nl2br(e($inspection->remarks)) !!}</dd>
                    </div>
                    @isset($inspection->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($inspection->status) }}">{{ $inspection->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($inspection->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($inspection, 'entryuser')) @lang('by') {{ optional($inspection->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($inspection->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($inspection, 'edituser') && $inspection->edit_id) @lang('by') {{ optional($inspection->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.quality.partials.inspection-summary', ['item' => $inspection])
        @include('admin.partials.erp-related', [
            'title' => 'Inspection Defects',
            'route' => 'inspectiondefect',
            'rows' => $related['inspection_defects'] ?? collect(),
            'addMany' => ['admin.inspection.adddefects', $inspection->id],
            'addQuery' => ['inspection_id' => $inspection->id],
            'locked' => (bool) (method_exists($inspection, 'childLocked') ? $inspection->childLocked('inspection_defects') : $inspection->children_locked),
            'columns' => [
                'Defect' => fn ($r) => collect([optional($r->defectCode)->code, optional($r->defectCode)->name])->filter()->implode(' - '),
                'Severity' => fn ($r) => ['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor'][$r->severity ?? ''] ?? $r->severity,
                'Found' => fn ($r) => $r->qty,
                'Remark' => fn ($r) => $r->remark,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'CAPAs',
            'route' => 'capa',
            'rows' => $related['capas'] ?? collect(),
            'addQuery' => ['inspection_id' => $inspection->id],
            'locked' => (bool) (method_exists($inspection, 'childLocked') ? $inspection->childLocked('capas') : $inspection->children_locked),
            'columns' => [
                'Corrective Action' => fn ($r) => \Illuminate\Support\Str::limit($r->action, 80),
                'Responsible' => fn ($r) => collect([optional($r->owner)->emp_id, optional($r->owner)->name])->filter()->implode(' - '),
                'Due On' => fn ($r) => optional($r->due_on)->format('d M Y'),
                'Closed On' => fn ($r) => optional($r->closed_on)->format('d M Y'),
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'inspection', 'record' => $inspection])
@endsection
