@extends('admin.layouts.app', ['title' => 'Export Desk'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Export;
        $cards = [
            ['EXP to Bank', number_format($toSubmit->count()), $totals->overdue ? __(':n overdue', ['n' => $totals->overdue]) : ($totals->due_soon ? __(':n due within :d days', ['n' => $totals->due_soon, 'd' => Export::warnDays()]) : __('None overdue')), 'bi-send', $totals->overdue ? 'danger' : ($totals->due_soon ? 'warning' : 'success')],
            ['Export Money Due', number_format($totals->money_due), $totals->money_overdue ? __(':n past the :m-month limit', ['n' => $totals->money_overdue, 'm' => Export::realizationMonths()]) : __('Due within 30 days'), 'bi-arrow-down-left-circle', $totals->money_overdue ? 'danger' : ($totals->money_due ? 'warning' : 'success')],
            ['Permits Running Out', number_format($totals->permits), __('Within 30 days'), 'bi-shield-exclamation', $totals->permits ? 'warning' : 'success'],
            ['Shipments Missing Papers', number_format($totals->shipments), __(':n shipments still in draft', ['n' => $totals->drafts]), 'bi-folder-x', $totals->shipments ? 'warning' : 'success'],
        ];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="card mt-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-globe2"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Export Desk')</h5>
                        <div class="erp-sub">{{ __('EXP forms go to the bank within :d days of the B/L date; export money comes home within :m months.', ['d' => Export::expSubmitDays(), 'm' => Export::realizationMonths()]) }}</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if (adminCan('admin.shipment.create'))<a href="{{ route('admin.shipment.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-send"></i> @lang('New Shipment')</a>@endif
                    @if (adminCan('admin.commercialinvoice.create'))<a href="{{ route('admin.commercialinvoice.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt"></i> @lang('New Invoice')</a>@endif
                    @if (adminCan('admin.expform.index'))<a href="{{ route('admin.expform.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-bank"></i> @lang('EXP Forms')</a>@endif
                </div>
            </div>
            <div class="card-body">
                <h6 class="erp-title mb-2"><i class="bi bi-send"></i> @lang('EXP forms to hand to the bank')</h6>
                @if ($toSubmit->isEmpty())
                    <div class="text-muted small mb-3">@lang('Nothing waiting: every EXP form is with the bank.')</div>
                @else
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th>@lang('EXP No.')</th><th>@lang('Shipment')</th><th>@lang('Invoice')</th><th>@lang('Buyer')</th><th class="text-end">@lang('Value')</th><th>@lang('Submit by')</th><th>@lang('Status')</th></tr></thead>
                            <tbody>
                            @foreach ($toSubmit as $e)
                                <tr>
                                    <td>@if (adminCan('admin.expform.show'))<a href="{{ route('admin.expform.show', $e->id) }}">{{ $e->exp_no ?: '#' . $e->id }}</a>@else{{ $e->exp_no }}@endif</td>
                                    <td>{{ $e->shipment_code }}</td><td>{{ $e->ci_code }}</td><td>{{ $e->buyer }}</td>
                                    <td class="text-end">{{ $e->currency }} {{ Export::money($e->value) }}</td>
                                    <td>{{ $e->submit_due_on ? \Carbon\Carbon::parse($e->submit_due_on)->format('d M Y') : '-' }}</td>
                                    <td><span class="badge bg-{{ $e->state_color }} {{ $e->state_color === 'warning' ? 'text-dark' : '' }}">{{ $e->state_label }}</span>@if ($e->business_model === 'agency') <span class="badge bg-light text-dark border">@lang('Factory exports')</span>@endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <h6 class="erp-title mb-2"><i class="bi bi-arrow-down-left-circle"></i> @lang('Export money with the bank')</h6>
                @if ($money->isEmpty())
                    <div class="text-muted small mb-3">@lang('No export money outstanding.')</div>
                @else
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th>@lang('EXP No.')</th><th>@lang('Invoice')</th><th>@lang('Buyer')</th><th class="text-end">@lang('Value')</th><th class="text-end">@lang('Received')</th><th>@lang('Due by')</th><th>@lang('Status')</th></tr></thead>
                            <tbody>
                            @foreach ($money as $e)
                                <tr>
                                    <td>@if (adminCan('admin.expform.show'))<a href="{{ route('admin.expform.show', $e->id) }}">{{ $e->exp_no ?: '#' . $e->id }}</a>@else{{ $e->exp_no }}@endif</td>
                                    <td>{{ $e->ci_code }}</td><td>{{ $e->buyer }}</td>
                                    <td class="text-end">{{ $e->currency }} {{ Export::money($e->value) }}</td>
                                    <td class="text-end">{{ Export::money($e->realized) }}</td>
                                    <td>{{ $e->repatriation_due_on ? \Carbon\Carbon::parse($e->repatriation_due_on)->format('d M Y') : '-' }}</td>
                                    <td><span class="badge bg-{{ $e->state_color }} {{ $e->state_color === 'warning' ? 'text-dark' : '' }}">{{ $e->state_label }}</span></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-12 col-xl-7">
                        <h6 class="erp-title mb-2"><i class="bi bi-folder-x"></i> @lang('Shipments still missing documents')</h6>
                        @if ($shipments->isEmpty())
                            <div class="text-muted small">@lang('Every open shipment has its documents.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr><th>@lang('Shipment')</th><th>@lang('Buyer')</th><th>@lang('Stage')</th><th>@lang('Still to come')</th></tr></thead>
                                    <tbody>
                                    @foreach ($shipments as $s)
                                        <tr>
                                            <td>@if (adminCan('admin.shipment.show'))<a href="{{ route('admin.shipment.show', $s->id) }}">{{ $s->code }}</a>@else{{ $s->code }}@endif</td>
                                            <td>{{ $s->buyer }}</td>
                                            <td>{!! Export::stageBadge($s->stage) !!}</td>
                                            <td class="small">{{ $s->missing->map(fn ($d) => __(Export::DOC_TYPES[$d] ?? $d))->implode(', ') }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                    <div class="col-12 col-xl-5">
                        <h6 class="erp-title mb-2"><i class="bi bi-shield-exclamation"></i> @lang('Permits running out')</h6>
                        @if ($permits->isEmpty())
                            <div class="text-muted small">@lang('No permit runs out in the next 30 days.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr><th>@lang('Permit')</th><th>@lang('For')</th><th>@lang('Expires')</th></tr></thead>
                                    <tbody>
                                    @foreach ($permits as $p)
                                        <tr>
                                            <td>@if (adminCan('admin.permit.show'))<a href="{{ route('admin.permit.show', $p->id) }}">{{ __(Export::PERMIT_TYPES[$p->permit_type ?? ''] ?? $p->permit_type) }}</a>@else{{ __(Export::PERMIT_TYPES[$p->permit_type ?? ''] ?? $p->permit_type) }}@endif<div class="small text-muted">{{ $p->number }}</div></td>
                                            <td class="small">{{ $p->target }}</td>
                                            <td>{{ \Carbon\Carbon::parse($p->expires_on)->format('d M Y') }}<div class="small {{ $p->days < 0 ? 'text-danger' : 'text-warning' }}">{{ $p->days < 0 ? __('Expired :d days ago', ['d' => -$p->days]) : __(':d days left', ['d' => $p->days]) }}</div></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
