@extends('admin.layouts.app', ['title' => 'Opportunity Details'])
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
                        <h5 class="erp-title">@lang('Opportunity Details')</h5>
                        <div class="erp-sub">#{{ $opportunity->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.opportunity.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Opportunities')</a>
                    @if (adminCan('admin.opportunity.edit'))
                        <a href="{{ route('admin.opportunity.edit', $opportunity->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.opportunity.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.opportunity.destroy', $opportunity->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $opportunity->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($opportunity->buyer)->code, optional($opportunity->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Title')</dt>
                        <dd>{{ $opportunity->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Stage')</dt>
                        <dd>{{ ['lead' => 'Lead', 'qualified' => 'Qualified', 'quotation' => 'Quotation sent', 'negotiation' => 'Negotiation', 'won' => 'Won', 'lost' => 'Lost'][$opportunity->stage ?? ''] ?? $opportunity->stage }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expected Value')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($opportunity->expected_value, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ collect([optional($opportunity->currency)->code, optional($opportunity->currency)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($opportunity->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expected Close')</dt>
                        <dd>{{ optional($opportunity->expected_close)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Owner')</dt>
                        <dd>{{ optional($opportunity->owner)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Source')</dt>
                        <dd>{{ ['existing_buyer' => 'Existing buyer', 'referral' => 'Referral', 'trade_fair' => 'Trade fair', 'email' => 'Email', 'website' => 'Website', 'visit' => 'Visit', 'other' => 'Other'][$opportunity->source ?? ''] ?? $opportunity->source }}</dd>
                    </div>
                    @isset($opportunity->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($opportunity->status) }}">{{ $opportunity->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($opportunity->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($opportunity, 'entryuser')) @lang('by') {{ optional($opportunity->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($opportunity->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($opportunity, 'edituser') && $opportunity->edit_id) @lang('by') {{ optional($opportunity->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
