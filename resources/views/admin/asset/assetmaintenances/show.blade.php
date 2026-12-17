@extends('admin.layouts.app', ['title' => 'Asset Repair or Service Details'])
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
                        <h5 class="erp-title">@lang('Asset Repair or Service Details')</h5>
                        <div class="erp-sub">#{{ $assetmaintenance->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.assetmaintenance.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Asset Repairs and Services')</a>
                    @if (adminCan('admin.assetmaintenance.edit') && ! $assetmaintenance->record_locked)
                        <a href="{{ route('admin.assetmaintenance.edit', $assetmaintenance->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.assetmaintenance.destroy') && ! $assetmaintenance->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.assetmaintenance.destroy', $assetmaintenance->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Asset')</dt>
                        <dd>{{ collect([optional($assetmaintenance->asset)->code, optional($assetmaintenance->asset)->title])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Type')</dt>
                        <dd>{{ ['repair' => 'Repair', 'service' => 'Routine service', 'amc' => 'Maintenance contract (AMC)', 'inspection' => 'Inspection / check', 'parts' => 'Parts replaced'][$assetmaintenance->type ?? ''] ?? $assetmaintenance->type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Service Provider')</dt>
                        <dd>{{ collect([optional($assetmaintenance->vendor)->code, optional($assetmaintenance->vendor)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Work Done')</dt>
                        <dd>{{ $assetmaintenance->work_done }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Serviced On')</dt>
                        <dd>{{ optional($assetmaintenance->serviced_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Cost (BDT)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($assetmaintenance->cost, 2, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill No.')</dt>
                        <dd>{{ $assetmaintenance->invoice_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Next Service Due')</dt>
                        <dd>{{ optional($assetmaintenance->next_due_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid by Expense (optional)')</dt>
                        <dd>{{ optional($assetmaintenance->expense)->invoice_no }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($assetmaintenance->remarks)) !!}</dd>
                    </div>
                    @isset($assetmaintenance->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($assetmaintenance->status) }}">{{ $assetmaintenance->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($assetmaintenance->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($assetmaintenance, 'entryuser')) @lang('by') {{ optional($assetmaintenance->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($assetmaintenance->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($assetmaintenance, 'edituser') && $assetmaintenance->edit_id) @lang('by') {{ optional($assetmaintenance->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
