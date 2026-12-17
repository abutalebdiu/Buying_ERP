@extends('admin.layouts.app', ['title' => 'Bill for Collection Details'])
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
                        <h5 class="erp-title">@lang('Bill for Collection Details')</h5>
                        <div class="erp-sub">#{{ $billsubmission->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.billsubmission.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Bills for Collection')</a>
                    @if (adminCan('admin.billsubmission.edit') && ! $billsubmission->record_locked)
                        <a href="{{ route('admin.billsubmission.edit', $billsubmission->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.billsubmission.destroy') && ! $billsubmission->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.billsubmission.destroy', $billsubmission->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commercial Invoice')</dt>
                        <dd>{{ $billsubmission->commercialInvoice?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Collecting Bank Account')</dt>
                        <dd>{{ optional($billsubmission->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Payment Terms')</dt>
                        <dd>{{ __(\App\Support\Income::PAYMENT_MODES[$billsubmission->payment_mode ?? ''] ?? (string) $billsubmission->payment_mode) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('D/A Tenor (days)')</dt>
                        <dd>{{ $billsubmission->tenor_days }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sent to Bank On')</dt>
                        <dd>{{ optional($billsubmission->submitted_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($billsubmission->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank Bill No.')</dt>
                        <dd>{{ $billsubmission->bank_ref }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($billsubmission->remarks)) !!}</dd>
                    </div>
                    @isset($billsubmission->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($billsubmission->status) }}">{{ $billsubmission->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($billsubmission->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($billsubmission, 'entryuser')) @lang('by') {{ optional($billsubmission->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($billsubmission->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($billsubmission, 'edituser') && $billsubmission->edit_id) @lang('by') {{ optional($billsubmission->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
