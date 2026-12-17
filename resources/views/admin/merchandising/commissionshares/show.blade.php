@extends('admin.layouts.app', ['title' => 'Commission Share Details'])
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
                        <h5 class="erp-title">@lang('Commission Share Details')</h5>
                        <div class="erp-sub">#{{ $commissionshare->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.commissionshare.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Commission Shares')</a>
                    @if (adminCan('admin.commissionshare.edit'))
                        <a href="{{ route('admin.commissionshare.edit', $commissionshare->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.commissionshare.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.commissionshare.destroy', $commissionshare->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ optional($commissionshare->order)->id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid To (type)')</dt>
                        <dd>{{ ['agent' => 'Agent (party)', 'employee' => 'Employee'][$commissionshare->party_type ?? ''] ?? $commissionshare->party_type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid To')</dt>
                        <dd>{{ $commissionshare->party_label }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Basis')</dt>
                        <dd>{{ ['percent' => 'Percent of the order commission', 'per_piece' => 'Per piece', 'fixed' => 'Fixed amount'][$commissionshare->basis ?? ''] ?? $commissionshare->basis }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($commissionshare->rate, 6, 2) }}</dd>
                    </div>
                    @isset($commissionshare->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($commissionshare->status) }}">{{ $commissionshare->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($commissionshare->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionshare, 'entryuser')) @lang('by') {{ optional($commissionshare->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($commissionshare->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionshare, 'edituser') && $commissionshare->edit_id) @lang('by') {{ optional($commissionshare->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
