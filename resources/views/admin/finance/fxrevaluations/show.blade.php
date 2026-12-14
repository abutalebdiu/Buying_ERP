@extends('admin.layouts.app', ['title' => 'FX Revaluation Details'])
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
                        <h5 class="erp-title">@lang('FX Revaluation Details')</h5>
                        <div class="erp-sub">#{{ $fxrevaluation->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.fxrevaluation.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('FX Revaluations')</a>
                    @if (adminCan('admin.fxrevaluation.edit') && ! $fxrevaluation->record_locked)
                        <a href="{{ route('admin.fxrevaluation.edit', $fxrevaluation->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.fxrevaluation.destroy') && ! $fxrevaluation->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.fxrevaluation.destroy', $fxrevaluation->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Revalue On (month end)')</dt>
                        <dd>{{ optional($fxrevaluation->revalued_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $fxrevaluation->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Closing Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($fxrevaluation->rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ledger')</dt>
                        <dd>{{ $fxrevaluation->ledgerAccount ? $fxrevaluation->ledgerAccount->code.' '.$fxrevaluation->ledgerAccount->name : '' }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($fxrevaluation->remarks)) !!}</dd>
                    </div>
                    @isset($fxrevaluation->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($fxrevaluation->status) }}">{{ $fxrevaluation->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($fxrevaluation->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($fxrevaluation, 'entryuser')) @lang('by') {{ optional($fxrevaluation->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($fxrevaluation->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($fxrevaluation, 'edituser') && $fxrevaluation->edit_id) @lang('by') {{ optional($fxrevaluation->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
