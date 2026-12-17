@extends('admin.layouts.app', ['title' => 'Recovery from Factory Details'])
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
                        <h5 class="erp-title">@lang('Recovery from Factory Details')</h5>
                        <div class="erp-sub">#{{ $factoryrecovery->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.factoryrecovery.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Recoveries from Factory')</a>
                    @if (adminCan('admin.factoryrecovery.edit') && ! $factoryrecovery->record_locked)
                        <a href="{{ route('admin.factoryrecovery.edit', $factoryrecovery->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.factoryrecovery.destroy') && ! $factoryrecovery->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.factoryrecovery.destroy', $factoryrecovery->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Claim')</dt>
                        <dd>{{ $factoryrecovery->buyerClaim?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($factoryrecovery->factory)->code, optional($factoryrecovery->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Recovered')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($factoryrecovery->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('How')</dt>
                        <dd>{{ __(\App\Support\Income::RECOVERY_METHODS[$factoryrecovery->method ?? ''] ?? (string) $factoryrecovery->method) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Recovered On')</dt>
                        <dd>{{ optional($factoryrecovery->recovered_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid Into (if paid by bank)')</dt>
                        <dd>{{ optional($factoryrecovery->account)->title }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($factoryrecovery->remarks)) !!}</dd>
                    </div>
                    @isset($factoryrecovery->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($factoryrecovery->status) }}">{{ $factoryrecovery->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($factoryrecovery->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($factoryrecovery, 'entryuser')) @lang('by') {{ optional($factoryrecovery->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($factoryrecovery->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($factoryrecovery, 'edituser') && $factoryrecovery->edit_id) @lang('by') {{ optional($factoryrecovery->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
