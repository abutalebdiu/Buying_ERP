@extends('admin.layouts.app', ['title' => 'Bank Limit Details'])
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
                        <h5 class="erp-title">@lang('Bank Limit Details')</h5>
                        <div class="erp-sub">#{{ $bankfacility->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.bankfacility.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Bank Limits')</a>
                    @if (adminCan('admin.bankfacility.edit') && ! $bankfacility->record_locked)
                        <a href="{{ route('admin.bankfacility.edit', $bankfacility->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.bankfacility.destroy') && ! $bankfacility->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.bankfacility.destroy', $bankfacility->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank')</dt>
                        <dd>{{ $bankfacility->bank_name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Our Bank Account')</dt>
                        <dd>{{ optional($bankfacility->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Limit Type')</dt>
                        <dd>{{ __(\App\Support\Lc::FACILITY_TYPES[$bankfacility->facility_type ?? ''] ?? (string) $bankfacility->facility_type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Limit')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($bankfacility->limit_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $bankfacility->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($bankfacility->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Valid Until')</dt>
                        <dd>{{ optional($bankfacility->valid_until)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($bankfacility->remarks)) !!}</dd>
                    </div>
                    @isset($bankfacility->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($bankfacility->status) }}">{{ $bankfacility->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($bankfacility->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($bankfacility, 'entryuser')) @lang('by') {{ optional($bankfacility->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($bankfacility->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($bankfacility, 'edituser') && $bankfacility->edit_id) @lang('by') {{ optional($bankfacility->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.lc.partials.facility-summary', ['item' => $bankfacility])
        @include('admin.partials.erp-related', [
            'title' => 'Packing Credit & EDF',
            'route' => 'exportloan',
            'rows' => $related['export_loans'] ?? collect(),
            'addQuery' => ['bank_facility_id' => $bankfacility->id],
            'locked' => (bool) (method_exists($bankfacility, 'childLocked') ? $bankfacility->childLocked('export_loans') : $bankfacility->children_locked),
            'addable' => ! method_exists($bankfacility, 'childAddable') || $bankfacility->childAddable('export_loans'),
            'columns' => [
                'Loan Ref.' => fn ($r) => $r->code,
                'Export LC' => fn ($r) => $r->lc?->lc_no,
                'Sales Contract' => fn ($r) => optional($r->salesContract)->code,
                'Disbursed On' => fn ($r) => optional($r->disbursed_on)->format('d M Y'),
                'Loan Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Currency' => fn ($r) => $r->currency?->code,
                'Due On' => fn ($r) => optional($r->due_on)->format('d M Y'),
                'Adjusted from Proceeds' => fn ($r) => \App\Lib\ErpFormat::number($r->adjusted_amount, 4, 2),
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
@endsection
