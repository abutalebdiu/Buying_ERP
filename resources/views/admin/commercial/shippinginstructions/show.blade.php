@extends('admin.layouts.app', ['title' => 'Shipping Instruction Details'])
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
                        <h5 class="erp-title">@lang('Shipping Instruction Details')</h5>
                        <div class="erp-sub">#{{ $shippinginstruction->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.shippinginstruction.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Shipping Instructions')</a>
                    @if (adminCan('admin.shippinginstruction.edit') && ! $shippinginstruction->record_locked)
                        <a href="{{ route('admin.shippinginstruction.edit', $shippinginstruction->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.shippinginstruction.destroy') && ! $shippinginstruction->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.shippinginstruction.destroy', $shippinginstruction->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $shippinginstruction->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sent On')</dt>
                        <dd>{{ optional($shippinginstruction->sent_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Notify Party')</dt>
                        <dd>{!! nl2br(e($shippinginstruction->notify_party)) !!}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Consignee')</dt>
                        <dd>{!! nl2br(e($shippinginstruction->consignee)) !!}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Shipping Marks')</dt>
                        <dd>{!! nl2br(e($shippinginstruction->marks)) !!}</dd>
                    </div>
                    @isset($shippinginstruction->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($shippinginstruction->status) }}">{{ $shippinginstruction->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($shippinginstruction->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($shippinginstruction, 'entryuser')) @lang('by') {{ optional($shippinginstruction->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($shippinginstruction->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($shippinginstruction, 'edituser') && $shippinginstruction->edit_id) @lang('by') {{ optional($shippinginstruction->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
