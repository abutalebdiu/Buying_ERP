@extends('admin.layouts.app', ['title' => 'EXP Form Details'])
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
                        <h5 class="erp-title">@lang('EXP Form Details')</h5>
                        <div class="erp-sub">#{{ $expform->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.expform.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('EXP Forms')</a>
                    @if (adminCan('admin.expform.edit') && ! $expform->record_locked)
                        <a href="{{ route('admin.expform.edit', $expform->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.expform.destroy') && ! $expform->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.expform.destroy', $expform->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('EXP No.')</dt>
                        <dd>{{ $expform->exp_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $expform->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commercial Invoice')</dt>
                        <dd>{{ $expform->commercialInvoice?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('AD Bank Account')</dt>
                        <dd>{{ optional($expform->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Issued On')</dt>
                        <dd>{{ optional($expform->issued_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Submitted to Bank On')</dt>
                        <dd>{{ ($expform->submitted_on ? \Carbon\Carbon::parse($expform->submitted_on)->format('d M Y') : $expform->exp_state[1]) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($expform->remarks)) !!}</dd>
                    </div>
                    @isset($expform->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($expform->status) }}">{{ $expform->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($expform->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($expform, 'entryuser')) @lang('by') {{ optional($expform->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($expform->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($expform, 'edituser') && $expform->edit_id) @lang('by') {{ optional($expform->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.commercial.partials.exp-summary', ['item' => $expform])
    </div>
    @include('admin.partials.attachments', ['type' => 'expform', 'record' => $expform])
@endsection
