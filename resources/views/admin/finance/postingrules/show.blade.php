@extends('admin.layouts.app', ['title' => 'Posting Rule Details'])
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
                        <h5 class="erp-title">@lang('Posting Rule Details')</h5>
                        <div class="erp-sub">#{{ $postingrule->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.postingrule.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Posting Rules')</a>
                    @if (adminCan('admin.postingrule.edit') && ! $postingrule->record_locked)
                        <a href="{{ route('admin.postingrule.edit', $postingrule->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.postingrule.destroy') && ! $postingrule->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.postingrule.destroy', $postingrule->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Event')</dt>
                        <dd>{{ __(\App\Support\Finance::eventLabel($postingrule->event)) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Business Model')</dt>
                        <dd>{{ __(\App\Support\Finance::MODELS[$postingrule->business_model ?? ''] ?? $postingrule->business_model) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Money Path')</dt>
                        <dd>{{ __(\App\Support\Finance::PATHS[$postingrule->money_path ?? ''] ?? $postingrule->money_path) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Debit Ledger (blank: from the record)')</dt>
                        <dd>{{ $postingrule->debitLedger ? $postingrule->debitLedger->code.' '.$postingrule->debitLedger->name : __(\App\Support\Finance::FROM_LABELS[\App\Support\Finance::blankSide($postingrule->event, 'debit')] ?? 'Not set') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Credit Ledger (blank: from the record)')</dt>
                        <dd>{{ $postingrule->creditLedger ? $postingrule->creditLedger->code.' '.$postingrule->creditLedger->name : __(\App\Support\Finance::FROM_LABELS[\App\Support\Finance::blankSide($postingrule->event, 'credit')] ?? 'Not set') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Description')</dt>
                        <dd>{{ $postingrule->description }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rule Is On')</dt>
                        <dd>{{ $postingrule->is_active ? __('Yes') : __('No') }}</dd>
                    </div>
                    @isset($postingrule->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($postingrule->status) }}">{{ $postingrule->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($postingrule->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($postingrule, 'entryuser')) @lang('by') {{ optional($postingrule->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($postingrule->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($postingrule, 'edituser') && $postingrule->edit_id) @lang('by') {{ optional($postingrule->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
