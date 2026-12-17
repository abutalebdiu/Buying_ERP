@extends('admin.layouts.app', ['title' => 'Certificate of Origin Details'])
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
                        <h5 class="erp-title">@lang('Certificate of Origin Details')</h5>
                        <div class="erp-sub">#{{ $coorecord->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.coorecord.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Certificates of Origin')</a>
                    @if (adminCan('admin.coorecord.edit') && ! $coorecord->record_locked)
                        <a href="{{ route('admin.coorecord.edit', $coorecord->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.coorecord.destroy') && ! $coorecord->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.coorecord.destroy', $coorecord->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $coorecord->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Certificate')</dt>
                        <dd>{{ __(\App\Support\Export::COO_TYPES[$coorecord->type ?? ''] ?? (string) $coorecord->type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Certificate No.')</dt>
                        <dd>{{ $coorecord->number }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Issued On')</dt>
                        <dd>{{ optional($coorecord->issued_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Issued By')</dt>
                        <dd>{{ $coorecord->issued_by }}</dd>
                    </div>
                    @isset($coorecord->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($coorecord->status) }}">{{ $coorecord->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($coorecord->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($coorecord, 'entryuser')) @lang('by') {{ optional($coorecord->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($coorecord->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($coorecord, 'edituser') && $coorecord->edit_id) @lang('by') {{ optional($coorecord->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'coorecord', 'record' => $coorecord])
@endsection
