@extends('admin.layouts.app', ['title' => 'Money Share Details'])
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
                        <h5 class="erp-title">@lang('Money Share Details')</h5>
                        <div class="erp-sub">#{{ $realizationdistribution->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.realizationdistribution.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Money Shared Out')</a>
                    @if (adminCan('admin.realizationdistribution.edit') && ! $realizationdistribution->record_locked)
                        <a href="{{ route('admin.realizationdistribution.edit', $realizationdistribution->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.realizationdistribution.destroy') && ! $realizationdistribution->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.realizationdistribution.destroy', $realizationdistribution->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Export Money')</dt>
                        <dd>{{ $realizationdistribution->realization?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Goes To')</dt>
                        <dd>{{ __(\App\Support\Income::DIST_HEADS[$realizationdistribution->head ?? ''] ?? (string) $realizationdistribution->head) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank Account')</dt>
                        <dd>{{ optional($realizationdistribution->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($realizationdistribution->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commission Invoice')</dt>
                        <dd>{{ optional($realizationdistribution->commissionInvoice)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory Payable')</dt>
                        <dd>{{ optional($realizationdistribution->factoryPayable)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('BTB Bill')</dt>
                        <dd>{{ optional($realizationdistribution->btbAcceptance)->id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Packing Credit / EDF')</dt>
                        <dd>{{ optional($realizationdistribution->exportLoan)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Remarks')</dt>
                        <dd>{{ $realizationdistribution->remarks }}</dd>
                    </div>
                    @isset($realizationdistribution->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($realizationdistribution->status) }}">{{ $realizationdistribution->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($realizationdistribution->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($realizationdistribution, 'entryuser')) @lang('by') {{ optional($realizationdistribution->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($realizationdistribution->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($realizationdistribution, 'edituser') && $realizationdistribution->edit_id) @lang('by') {{ optional($realizationdistribution->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
