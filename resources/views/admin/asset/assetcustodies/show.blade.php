@extends('admin.layouts.app', ['title' => 'Asset Handover Details'])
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
                        <h5 class="erp-title">@lang('Asset Handover Details')</h5>
                        <div class="erp-sub">#{{ $assetcustody->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.assetcustody.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Asset Handovers')</a>
                    @if (adminCan('admin.assetcustody.edit') && ! $assetcustody->record_locked)
                        <a href="{{ route('admin.assetcustody.edit', $assetcustody->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.assetcustody.destroy') && ! $assetcustody->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.assetcustody.destroy', $assetcustody->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Asset')</dt>
                        <dd>{{ collect([optional($assetcustody->asset)->code, optional($assetcustody->asset)->title])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Given To')</dt>
                        <dd>{{ collect([optional($assetcustody->employee)->emp_id, optional($assetcustody->employee)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Quantity')</dt>
                        <dd>{{ $assetcustody->qty }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Kept At')</dt>
                        <dd>{{ $assetcustody->location }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Purpose')</dt>
                        <dd>{{ $assetcustody->purpose }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Given On')</dt>
                        <dd>{{ optional($assetcustody->given_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Condition When Given')</dt>
                        <dd>{{ ['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged'][$assetcustody->condition_out ?? ''] ?? $assetcustody->condition_out }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Returned On (blank: still held)')</dt>
                        <dd>{{ optional($assetcustody->returned_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Condition on Return')</dt>
                        <dd>{{ ['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged', 'lost' => 'Lost'][$assetcustody->condition_in ?? ''] ?? $assetcustody->condition_in }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Return Note')</dt>
                        <dd>{{ $assetcustody->return_note }}</dd>
                    </div>
                    @isset($assetcustody->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($assetcustody->status) }}">{{ $assetcustody->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($assetcustody->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($assetcustody, 'entryuser')) @lang('by') {{ optional($assetcustody->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($assetcustody->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($assetcustody, 'edituser') && $assetcustody->edit_id) @lang('by') {{ optional($assetcustody->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
