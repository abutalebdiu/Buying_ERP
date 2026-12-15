@extends('admin.layouts.app', ['title' => 'Inquiry Details'])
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
                        <h5 class="erp-title">@lang('Inquiry Details')</h5>
                        <div class="erp-sub">#{{ $inquiry->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.inquiry.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Inquiries')</a>
                    @if (adminCan('admin.quotation.create'))
                        <a href="{{ route('admin.quotation.create', ['inquiry_id' => $inquiry->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-tags"></i> @lang('Make Price Offer')</a>
                    @endif
                    @if (adminCan('admin.inquiry.edit'))
                        <a href="{{ route('admin.inquiry.edit', $inquiry->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.inquiry.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.inquiry.destroy', $inquiry->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $inquiry->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($inquiry->buyer)->code, optional($inquiry->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Received On')</dt>
                        <dd>{{ optional($inquiry->received_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Due On')</dt>
                        <dd>{{ optional($inquiry->due_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Season')</dt>
                        <dd>{{ collect([optional($inquiry->season)->code, optional($inquiry->season)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Merchandiser')</dt>
                        <dd>{{ collect([optional($inquiry->merchandiser)->emp_id, optional($inquiry->merchandiser)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    @if($inquiry->website_lead_id)
                        <div class="col-12 col-md-4">
                            <dt>@lang('From website')</dt>
                            <dd>
                                @if(adminCan('admin.websitelead.show'))
                                    <a href="{{ route('admin.websitelead.show', $inquiry->website_lead_id) }}"><i class="bi bi-globe"></i> @lang('Website lead') #{{ $inquiry->website_lead_id }}</a>
                                @else @lang('Website lead') #{{ $inquiry->website_lead_id }} @endif
                            </dd>
                        </div>
                    @endif
                    @isset($inquiry->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($inquiry->status) }}">{{ $inquiry->status }}</span></dd>
                        </div>
                    @endisset
                    @if($inquiry->notes)
                        <div class="col-12">
                            <dt>@lang('Notes')</dt>
                            <dd class="text-wrap">{!! nl2br(e($inquiry->notes)) !!}</dd>
                        </div>
                    @endif
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($inquiry->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($inquiry, 'entryuser')) @lang('by') {{ optional($inquiry->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($inquiry->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($inquiry, 'edituser') && $inquiry->edit_id) @lang('by') {{ optional($inquiry->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.partials.erp-related', [
            'title' => 'Inquiry Items',
            'route' => 'inquiryitem',
            'rows' => $related['inquiry_items'] ?? collect(),
            'addQuery' => ['inquiry_id' => $inquiry->id],
            'columns' => [
                'Style' => fn ($r) => optional($r->style)->style_no,
                'Qty' => fn ($r) => \App\Lib\ErpFormat::number($r->qty, 3, 2),
                'UOM' => fn ($r) => collect([optional($r->uom)->code, optional($r->uom)->name])->filter()->implode(' - '),
                'Target Price' => fn ($r) => \App\Lib\ErpFormat::number($r->target_price, 4, 2),
            ],
        ])
    </div>
@endsection
