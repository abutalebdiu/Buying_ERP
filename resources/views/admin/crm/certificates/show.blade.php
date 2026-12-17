@extends('admin.layouts.app', ['title' => 'Certificate Details'])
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
                        <h5 class="erp-title">@lang('Certificate Details')</h5>
                        <div class="erp-sub">#{{ $certificate->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.certificate.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Certificates')</a>
                    @if (adminCan('admin.certificate.edit'))
                        <a href="{{ route('admin.certificate.edit', $certificate->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.certificate.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.certificate.destroy', $certificate->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Party Type')</dt>
                        <dd>{{ ['App\\Models\\User' => 'Party'][$certificate->holder_type ?? ''] ?? $certificate->holder_type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Party')</dt>
                        <dd>{{ collect([optional($certificate->holder)->code, optional($certificate->holder)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Type')</dt>
                        <dd>{{ ['trade_licence' => 'Trade licence', 'irc' => 'IRC (import)', 'erc' => 'ERC (export)', 'bond_licence' => 'Bond licence', 'bgmea' => 'BGMEA membership', 'bkmea' => 'BKMEA membership', 'fire' => 'Fire licence', 'environment' => 'Environment clearance', 'rsc' => 'RSC / building safety', 'bsci' => 'amfori BSCI', 'sedex' => 'Sedex / SMETA', 'wrap' => 'WRAP', 'oeko_tex' => 'OEKO-TEX', 'gots' => 'GOTS', 'iso' => 'ISO', 'other' => 'Other'][$certificate->type ?? ''] ?? $certificate->type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Number')</dt>
                        <dd>{{ $certificate->number }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Issued On')</dt>
                        <dd>{{ optional($certificate->issued_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expires On')</dt>
                        <dd>{{ optional($certificate->expires_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($certificate->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($certificate->status) }}">{{ $certificate->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($certificate->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($certificate, 'entryuser')) @lang('by') {{ optional($certificate->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($certificate->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($certificate, 'edituser') && $certificate->edit_id) @lang('by') {{ optional($certificate->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
