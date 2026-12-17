@extends('admin.layouts.app', ['title' => 'Payment Term Details'])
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
                        <h5 class="erp-title">@lang('Payment Term Details')</h5>
                        <div class="erp-sub">#{{ $paymentterm->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.paymentterm.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Payment Terms')</a>
                    @if (adminCan('admin.paymentterm.edit'))
                        <a href="{{ route('admin.paymentterm.edit', $paymentterm->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.paymentterm.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.paymentterm.destroy', $paymentterm->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $paymentterm->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $paymentterm->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Type')</dt>
                        <dd>{{ ['lc_sight' => 'LC at sight', 'lc_usance' => 'LC usance', 'tt_advance' => 'TT in advance', 'tt_after' => 'TT after shipment', 'dp' => 'D/P', 'da' => 'D/A', 'cad' => 'CAD', 'open' => 'Open account'][$paymentterm->type ?? ''] ?? $paymentterm->type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Days')</dt>
                        <dd>{{ $paymentterm->days }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Advance %')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($paymentterm->advance_pct, 4, 2) }}</dd>
                    </div>
                    @isset($paymentterm->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($paymentterm->status) }}">{{ $paymentterm->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($paymentterm->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($paymentterm, 'entryuser')) @lang('by') {{ optional($paymentterm->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($paymentterm->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($paymentterm, 'edituser') && $paymentterm->edit_id) @lang('by') {{ optional($paymentterm->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
