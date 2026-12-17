@extends('admin.layouts.app', ['title' => 'Factory Payable Details'])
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
                        <h5 class="erp-title">@lang('Factory Payable Details')</h5>
                        <div class="erp-sub">#{{ $factorypayable->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.factorypayable.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Factory Payables')</a>
                    @if (adminCan('admin.factorypayable.edit') && ! $factorypayable->record_locked)
                        <a href="{{ route('admin.factorypayable.edit', $factorypayable->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.factorypayable.destroy') && ! $factorypayable->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.factorypayable.destroy', $factorypayable->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($factorypayable->factory)->code, optional($factorypayable->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $factorypayable->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('From Export Money')</dt>
                        <dd>{{ $factorypayable->realization?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Owed to Factory')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($factorypayable->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Due Date')</dt>
                        <dd>{{ optional($factorypayable->due_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid Direct')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($factorypayable->paid_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid On')</dt>
                        <dd>{{ optional($factorypayable->paid_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Paid From Account')</dt>
                        <dd>{{ optional($factorypayable->account)->title }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($factorypayable->remarks)) !!}</dd>
                    </div>
                    @isset($factorypayable->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($factorypayable->status) }}">{{ $factorypayable->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($factorypayable->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($factorypayable, 'entryuser')) @lang('by') {{ optional($factorypayable->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($factorypayable->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($factorypayable, 'edituser') && $factorypayable->edit_id) @lang('by') {{ optional($factorypayable->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.realization.partials.payable-summary', ['item' => $factorypayable])
        @include('admin.partials.erp-related', [
            'title' => 'Credit & Debit Notes',
            'route' => 'creditdebitnote',
            'rows' => $related['credit_debit_notes'] ?? collect(),
            'addQuery' => ['factory_payable_id' => $factorypayable->id],
            'locked' => (bool) (method_exists($factorypayable, 'childLocked') ? $factorypayable->childLocked('credit_debit_notes') : $factorypayable->children_locked),
            'addable' => ! method_exists($factorypayable, 'childAddable') || $factorypayable->childAddable('credit_debit_notes'),
            'columns' => [
                'Note No.' => fn ($r) => $r->code,
                'Note' => fn ($r) => __(\App\Support\Income::NOTE_TYPES[$r->note_type ?? ''] ?? (string) $r->note_type),
                'To Party' => fn ($r) => collect([optional($r->party)->code, optional($r->party)->company_name])->filter()->implode(' - '),
                'Issue Date' => fn ($r) => optional($r->issued_on)->format('d M Y'),
                'Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Against' => fn ($r) => $r->reference_label,
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
@endsection
