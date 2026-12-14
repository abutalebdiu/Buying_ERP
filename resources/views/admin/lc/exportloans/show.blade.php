@extends('admin.layouts.app', ['title' => 'Export Loan Details'])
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
                        <h5 class="erp-title">@lang('Export Loan Details')</h5>
                        <div class="erp-sub">#{{ $exportloan->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.exportloan.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Packing Credit & EDF')</a>
                    @if (adminCan('admin.exportloan.edit') && ! $exportloan->record_locked)
                        <a href="{{ route('admin.exportloan.edit', $exportloan->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.exportloan.destroy') && ! $exportloan->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.exportloan.destroy', $exportloan->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank Limit')</dt>
                        <dd>{{ collect([$exportloan->bankFacility?->bank_name, strtoupper((string) $exportloan->bankFacility?->facility_type)])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Export LC')</dt>
                        <dd>{{ $exportloan->lc?->lc_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sales Contract')</dt>
                        <dd>{{ optional($exportloan->salesContract)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Disbursed On')</dt>
                        <dd>{{ optional($exportloan->disbursed_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Loan Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($exportloan->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $exportloan->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($exportloan->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Interest %')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($exportloan->interest_rate, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Due On')</dt>
                        <dd>{{ optional($exportloan->due_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Adjusted from Proceeds')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($exportloan->adjusted_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($exportloan->remarks)) !!}</dd>
                    </div>
                    @isset($exportloan->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($exportloan->status) }}">{{ $exportloan->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($exportloan->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($exportloan, 'entryuser')) @lang('by') {{ optional($exportloan->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($exportloan->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($exportloan, 'edituser') && $exportloan->edit_id) @lang('by') {{ optional($exportloan->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
