@extends('admin.layouts.app', ['title' => 'BTB Acceptance Details'])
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
                        <h5 class="erp-title">@lang('BTB Acceptance Details')</h5>
                        <div class="erp-sub">#{{ $btbacceptance->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.btbacceptance.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('BTB Acceptances')</a>
                    @if (adminCan('admin.btbacceptance.edit') && ! $btbacceptance->record_locked)
                        <a href="{{ route('admin.btbacceptance.edit', $btbacceptance->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.btbacceptance.destroy') && ! $btbacceptance->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.btbacceptance.destroy', $btbacceptance->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('BTB LC')</dt>
                        <dd>{{ $btbacceptance->btbLc?->btb_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Supplier Bill No.')</dt>
                        <dd>{{ $btbacceptance->bill_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Documents Received')</dt>
                        <dd>{{ optional($btbacceptance->docs_received_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Accepted On')</dt>
                        <dd>{{ optional($btbacceptance->accepted_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($btbacceptance->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Maturity Date')</dt>
                        <dd>{{ optional($btbacceptance->maturity_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid On')</dt>
                        <dd>{{ optional($btbacceptance->paid_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($btbacceptance->remarks)) !!}</dd>
                    </div>
                    @isset($btbacceptance->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($btbacceptance->status) }}">{{ $btbacceptance->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($btbacceptance->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($btbacceptance, 'entryuser')) @lang('by') {{ optional($btbacceptance->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($btbacceptance->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($btbacceptance, 'edituser') && $btbacceptance->edit_id) @lang('by') {{ optional($btbacceptance->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
