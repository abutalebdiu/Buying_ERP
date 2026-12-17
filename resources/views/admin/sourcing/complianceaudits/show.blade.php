@extends('admin.layouts.app', ['title' => 'Compliance Audit Details'])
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
                        <h5 class="erp-title">@lang('Compliance Audit Details')</h5>
                        <div class="erp-sub">#{{ $complianceaudit->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.complianceaudit.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Compliance Audits')</a>
                    @if (adminCan('admin.complianceaudit.edit'))
                        <a href="{{ route('admin.complianceaudit.edit', $complianceaudit->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.complianceaudit.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.complianceaudit.destroy', $complianceaudit->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($complianceaudit->factory)->code, optional($complianceaudit->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Audit')</dt>
                        <dd>{{ ['bsci' => 'amfori BSCI', 'smeta' => 'Sedex SMETA', 'wrap' => 'WRAP', 'rsc' => 'RSC building safety', 'fire' => 'Fire safety', 'buyer_coc' => 'Buyer code of conduct', 'chemical' => 'Chemical (ZDHC)', 'other' => 'Other'][$complianceaudit->audit_type ?? ''] ?? $complianceaudit->audit_type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Audit Firm')</dt>
                        <dd>{{ $complianceaudit->auditor }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Audited On')</dt>
                        <dd>{{ optional($complianceaudit->audited_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Result')</dt>
                        <dd>{{ ['pass' => 'Pass', 'conditional' => 'Pass with corrective actions', 'fail' => 'Fail'][$complianceaudit->result ?? ''] ?? $complianceaudit->result }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Valid Until')</dt>
                        <dd>{{ optional($complianceaudit->valid_until)->format('d M Y') }}</dd>
                    </div>
                    @isset($complianceaudit->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($complianceaudit->status) }}">{{ $complianceaudit->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($complianceaudit->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($complianceaudit, 'entryuser')) @lang('by') {{ optional($complianceaudit->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($complianceaudit->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($complianceaudit, 'edituser') && $complianceaudit->edit_id) @lang('by') {{ optional($complianceaudit->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'complianceaudit', 'record' => $complianceaudit])
@endsection
