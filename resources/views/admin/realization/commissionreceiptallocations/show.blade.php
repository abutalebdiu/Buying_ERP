@extends('admin.layouts.app', ['title' => 'Invoice Paid Details'])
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
                        <h5 class="erp-title">@lang('Invoice Paid Details')</h5>
                        <div class="erp-sub">#{{ $commissionreceiptallocation->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.commissionreceiptallocation.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Invoices Paid')</a>
                    @if (adminCan('admin.commissionreceiptallocation.edit') && ! $commissionreceiptallocation->record_locked)
                        <a href="{{ route('admin.commissionreceiptallocation.edit', $commissionreceiptallocation->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.commissionreceiptallocation.destroy') && ! $commissionreceiptallocation->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.commissionreceiptallocation.destroy', $commissionreceiptallocation->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Money Received')</dt>
                        <dd>{{ $commissionreceiptallocation->commissionReceipt?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commission Invoice')</dt>
                        <dd>{{ $commissionreceiptallocation->commissionInvoice?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Amount Set Against')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($commissionreceiptallocation->amount, 4, 2) }}</dd>
                    </div>
                    @isset($commissionreceiptallocation->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($commissionreceiptallocation->status) }}">{{ $commissionreceiptallocation->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($commissionreceiptallocation->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionreceiptallocation, 'entryuser')) @lang('by') {{ optional($commissionreceiptallocation->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($commissionreceiptallocation->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionreceiptallocation, 'edituser') && $commissionreceiptallocation->edit_id) @lang('by') {{ optional($commissionreceiptallocation->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
