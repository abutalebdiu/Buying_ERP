@extends('admin.layouts.app', ['title' => 'Nomination Details'])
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
                        <h5 class="erp-title">@lang('Nomination Details')</h5>
                        <div class="erp-sub">#{{ $nomination->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.nomination.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Nominations')</a>
                    @if (adminCan('admin.nomination.edit'))
                        <a href="{{ route('admin.nomination.edit', $nomination->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.nomination.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.nomination.destroy', $nomination->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order Line')</dt>
                        <dd>{{ \App\Support\Sourcing::lineLabel($nomination->order_detail_id) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Nominated Factory')</dt>
                        <dd>{{ collect([optional($nomination->factory)->code, optional($nomination->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($nomination->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory Price / pc')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($nomination->factory_price, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $nomination->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($nomination->exchange_rate, 6, 2) }}</dd>
                    </div>
                    @isset($nomination->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($nomination->status) }}">{{ $nomination->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($nomination->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($nomination, 'entryuser')) @lang('by') {{ optional($nomination->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($nomination->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($nomination, 'edituser') && $nomination->edit_id) @lang('by') {{ optional($nomination->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
