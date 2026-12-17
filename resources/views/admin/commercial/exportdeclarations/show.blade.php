@extends('admin.layouts.app', ['title' => 'Bill of Export Details'])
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
                        <h5 class="erp-title">@lang('Bill of Export Details')</h5>
                        <div class="erp-sub">#{{ $exportdeclaration->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.exportdeclaration.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Bills of Export')</a>
                    @if (adminCan('admin.exportdeclaration.edit') && ! $exportdeclaration->record_locked)
                        <a href="{{ route('admin.exportdeclaration.edit', $exportdeclaration->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.exportdeclaration.destroy') && ! $exportdeclaration->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.exportdeclaration.destroy', $exportdeclaration->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $exportdeclaration->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill of Export No.')</dt>
                        <dd>{{ $exportdeclaration->number }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Declared On')</dt>
                        <dd>{{ optional($exportdeclaration->declared_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Customs Station')</dt>
                        <dd>{{ __(\App\Support\Export::CUSTOMS_STATIONS[$exportdeclaration->customs_station ?? ''] ?? (string) $exportdeclaration->customs_station) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('C&F Agent')</dt>
                        <dd>{{ collect([optional($exportdeclaration->cnfAgent)->code, optional($exportdeclaration->cnfAgent)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Assessed Value')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($exportdeclaration->assessed_value, 4, 2) }}</dd>
                    </div>
                    @isset($exportdeclaration->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($exportdeclaration->status) }}">{{ $exportdeclaration->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($exportdeclaration->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($exportdeclaration, 'entryuser')) @lang('by') {{ optional($exportdeclaration->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($exportdeclaration->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($exportdeclaration, 'edituser') && $exportdeclaration->edit_id) @lang('by') {{ optional($exportdeclaration->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'exportdeclaration', 'record' => $exportdeclaration])
@endsection
