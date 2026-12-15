@extends('admin.layouts.app', ['title' => 'LC Amendment Details'])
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
                        <h5 class="erp-title">@lang('LC Amendment Details')</h5>
                        <div class="erp-sub">#{{ $lcamendment->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.lcamendment.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('LC Amendments')</a>
                    @if (adminCan('admin.lcamendment.edit') && ! $lcamendment->record_locked)
                        <a href="{{ route('admin.lcamendment.edit', $lcamendment->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.lcamendment.destroy') && ! $lcamendment->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.lcamendment.destroy', $lcamendment->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('LC')</dt>
                        <dd>{{ $lcamendment->lc?->lc_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Amendment Date')</dt>
                        <dd>{{ optional($lcamendment->amended_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('New LC Amount')</dt>
                        <dd>{{ (float) $lcamendment->new_amount > 0 ? \App\Lib\ErpFormat::number($lcamendment->new_amount, 4, 2) : __('No change') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('New Expiry Date')</dt>
                        <dd>{{ optional($lcamendment->new_expires_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('New Last Shipment Date')</dt>
                        <dd>{{ optional($lcamendment->new_last_ship_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('What Changed')</dt>
                        <dd>{!! nl2br(e($lcamendment->changes)) !!}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Accepted On')</dt>
                        <dd>{{ optional($lcamendment->accepted_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($lcamendment->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($lcamendment->status) }}">{{ $lcamendment->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($lcamendment->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($lcamendment, 'entryuser')) @lang('by') {{ optional($lcamendment->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($lcamendment->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($lcamendment, 'edituser') && $lcamendment->edit_id) @lang('by') {{ optional($lcamendment->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'lcamendment', 'record' => $lcamendment])
@endsection
