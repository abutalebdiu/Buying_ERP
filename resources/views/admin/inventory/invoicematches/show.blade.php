@extends('admin.layouts.app', ['title' => 'Bill Match Details'])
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
                        <h5 class="erp-title">@lang('Bill Match Details')</h5>
                        <div class="erp-sub">#{{ $invoicematch->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.invoicematch.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Bill Matches')</a>
                    @if (adminCan('admin.invoicematch.edit') && ! $invoicematch->record_locked)
                        <a href="{{ route('admin.invoicematch.edit', $invoicematch->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.invoicematch.destroy') && ! $invoicematch->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.invoicematch.destroy', $invoicematch->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Purchase')</dt>
                        <dd>{{ $invoicematch->purchase?->pid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('GRN')</dt>
                        <dd>{{ $invoicematch->grn?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Supplier Bill No.')</dt>
                        <dd>{{ $invoicematch->bill_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill Date')</dt>
                        <dd>{{ optional($invoicematch->bill_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill Amount (BDT)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($invoicematch->bill_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($invoicematch->remarks)) !!}</dd>
                    </div>
                    @isset($invoicematch->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($invoicematch->status) }}">{{ $invoicematch->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($invoicematch->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($invoicematch, 'entryuser')) @lang('by') {{ optional($invoicematch->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($invoicematch->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($invoicematch, 'edituser') && $invoicematch->edit_id) @lang('by') {{ optional($invoicematch->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
