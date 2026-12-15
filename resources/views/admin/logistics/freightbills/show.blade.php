@extends('admin.layouts.app', ['title' => 'Freight Bill Details'])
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
                        <h5 class="erp-title">@lang('Freight Bill Details')</h5>
                        <div class="erp-sub">#{{ $freightbill->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.freightbill.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Freight Bills')</a>
                    @if (adminCan('admin.freightbill.edit') && ! $freightbill->record_locked)
                        <a href="{{ route('admin.freightbill.edit', $freightbill->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.freightbill.destroy') && ! $freightbill->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.freightbill.destroy', $freightbill->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $freightbill->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Billed By')</dt>
                        <dd>{{ collect([optional($freightbill->vendor)->code, optional($freightbill->vendor)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Charge')</dt>
                        <dd>{{ $freightbill->costHead?->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill No.')</dt>
                        <dd>{{ $freightbill->bill_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill Date')</dt>
                        <dd>{{ optional($freightbill->bill_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Due On')</dt>
                        <dd>{{ optional($freightbill->due_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($freightbill->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $freightbill->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($freightbill->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($freightbill->paid_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid On')</dt>
                        <dd>{{ optional($freightbill->paid_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid From Account')</dt>
                        <dd>{{ optional($freightbill->account)->title }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($freightbill->remarks)) !!}</dd>
                    </div>
                    @isset($freightbill->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($freightbill->status) }}">{{ $freightbill->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($freightbill->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($freightbill, 'entryuser')) @lang('by') {{ optional($freightbill->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($freightbill->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($freightbill, 'edituser') && $freightbill->edit_id) @lang('by') {{ optional($freightbill->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.logistics.partials.bill-summary', ['item' => $freightbill])
    </div>
    @include('admin.partials.attachments', ['type' => 'freightbill', 'record' => $freightbill])
@endsection
