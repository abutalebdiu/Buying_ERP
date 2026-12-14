@extends('admin.layouts.app', ['title' => 'Claim Line Details'])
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
                        <h5 class="erp-title">@lang('Claim Line Details')</h5>
                        <div class="erp-sub">#{{ $claimline->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.claimline.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Claim Lines')</a>
                    @if (adminCan('admin.claimline.edit') && ! $claimline->record_locked)
                        <a href="{{ route('admin.claimline.edit', $claimline->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.claimline.destroy') && ! $claimline->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.claimline.destroy', $claimline->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Claim')</dt>
                        <dd>{{ $claimline->buyerClaim?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order Line')</dt>
                        <dd>{{ \App\Support\Sourcing::lineLabel($claimline->order_detail_id, false) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Defect')</dt>
                        <dd>{{ collect([optional($claimline->defectCode)->code, optional($claimline->defectCode)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Pcs')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($claimline->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($claimline->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Remarks')</dt>
                        <dd>{{ $claimline->remarks }}</dd>
                    </div>
                    @isset($claimline->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($claimline->status) }}">{{ $claimline->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($claimline->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($claimline, 'entryuser')) @lang('by') {{ optional($claimline->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($claimline->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($claimline, 'edituser') && $claimline->edit_id) @lang('by') {{ optional($claimline->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
