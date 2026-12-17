@extends('admin.layouts.app', ['title' => 'Discrepancy Details'])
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
                        <h5 class="erp-title">@lang('Discrepancy Details')</h5>
                        <div class="erp-sub">#{{ $discrepancy->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.discrepancy.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Discrepancies')</a>
                    @if (adminCan('admin.discrepancy.edit') && ! $discrepancy->record_locked)
                        <a href="{{ route('admin.discrepancy.edit', $discrepancy->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.discrepancy.destroy') && ! $discrepancy->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.discrepancy.destroy', $discrepancy->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Documents')</dt>
                        <dd>{{ $discrepancy->lcDocumentSubmission?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Discrepancy')</dt>
                        <dd>{{ __(\App\Support\Lc::DISCREPANCY_KINDS[$discrepancy->kind ?? ''] ?? (string) $discrepancy->kind) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Details')</dt>
                        <dd>{!! nl2br(e($discrepancy->description)) !!}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Discrepancy Fee')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($discrepancy->fee, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Settled On')</dt>
                        <dd>{{ optional($discrepancy->resolved_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($discrepancy->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($discrepancy->status) }}">{{ $discrepancy->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($discrepancy->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($discrepancy, 'entryuser')) @lang('by') {{ optional($discrepancy->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($discrepancy->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($discrepancy, 'edituser') && $discrepancy->edit_id) @lang('by') {{ optional($discrepancy->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
