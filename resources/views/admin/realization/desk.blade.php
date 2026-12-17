@extends('admin.layouts.app', ['title' => 'Commission Desk'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Export;
        use App\Support\Income;
        use Carbon\Carbon;
        $cards = [
            ['Commission Open', 'BDT ' . Export::money($totals->open_bdt), $totals->overdue ? __(':n invoices overdue', ['n' => $totals->overdue]) : __('Nothing overdue'), 'bi-receipt', $totals->overdue ? 'danger' : 'primary'],
            ['Shipped, Not Billed', 'BDT ' . Export::money($totals->to_bill), __(':n shipments', ['n' => $totals->to_bill_n]), 'bi-hourglass-split', $totals->to_bill_n ? 'warning' : 'success'],
            ['Export Money to Come', 'BDT ' . Export::money($totals->to_come_bdt), $totals->to_come_late ? __(':n past the EXP due date', ['n' => $totals->to_come_late]) : __('Our own invoices only'), 'bi-globe2', $totals->to_come_late ? 'danger' : 'info'],
            ['Factories to Pay', 'BDT ' . Export::money($totals->payable_bdt), $totals->unshared_bdt > 0 ? __('BDT :a received, not yet shared out', ['a' => Export::money($totals->unshared_bdt)]) : __('All money received is shared out'), 'bi-building', $totals->payable_bdt > 0 ? 'warning' : 'success'],
        ];
        $d = fn ($v) => $v ? Carbon::parse($v)->format('d M Y') : '-';
        $cur = fn ($id) => Export::currencyCode($id);
        $link = fn ($route, $id, $text) => adminCan($route) ? '<a href="' . route($route, $id) . '" class="fw-semibold">' . e($text) . '</a>' : '<span class="fw-semibold">' . e($text) . '</span>';
        $policy = $settings['commission.income_policy'];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card mt-3">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-receipt"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Commission to Collect')</h5>
                                <div class="erp-sub">@lang('Commission invoices not yet fully received, by due date. A memo receivable until the money comes (D05).')</div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @if (adminCan('admin.commissioninvoice.create'))<a href="{{ route('admin.commissioninvoice.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> @lang('New Invoice')</a>@endif
                            @if (adminCan('admin.commissionreceipt.create'))<a href="{{ route('admin.commissionreceipt.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-cash"></i> @lang('Money Received')</a>@endif
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($invoices->isEmpty())
                            <div class="text-muted small">@lang('No commission is waiting to be received.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr>
                                        <th>@lang('Invoice')</th><th>@lang('Payer')</th><th class="text-end">@lang('Amount')</th><th class="text-end">@lang('Still Open')</th><th>@lang('Due')</th><th>@lang('Status')</th>
                                    </tr></thead>
                                    <tbody>
                                    @foreach ($invoices as $i)
                                        <tr>
                                            <td>{!! $link('admin.commissioninvoice.show', $i->id, $i->code) !!}<div class="small text-muted">{{ $d($i->invoice_on) }}</div></td>
                                            <td>{{ $i->payer }}</td>
                                            <td class="text-end text-nowrap">{{ $cur($i->currency_id) }} {{ Export::money($i->amount) }}</td>
                                            <td class="text-end text-nowrap fw-semibold">{{ $cur($i->currency_id) }} {{ Export::money($i->open) }}</td>
                                            <td class="text-nowrap">{{ $d($i->due_on) }}</td>
                                            <td>{!! Income::badge($i->state, $i->state_label) !!}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-hourglass-split"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Shipped, Not Yet Billed')</h5>
                            <div class="erp-sub">@lang('Commission earned on goods already shipped (agency orders) with no commission invoice for it yet.')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($toBill->isEmpty())
                            <div class="text-muted small">@lang('Every shipped agency order has its commission invoice.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr><th>@lang('Shipment')</th><th>@lang('Order')</th><th>@lang('B/L Date')</th><th class="text-end">@lang('Commission')</th><th></th></tr></thead>
                                    <tbody>
                                    @foreach ($toBill as $p)
                                        <tr>
                                            <td>{!! $link('admin.shipment.show', $p->shipment_id, $p->shipment) !!}</td>
                                            <td>{!! $link('admin.ordermerch.show', $p->order_id, $p->oid) !!}<div class="small text-muted">{{ $p->money_path === 'pass_through' ? __('Buyer pays us') : __('Commission only') }}</div></td>
                                            <td class="text-nowrap">{{ $d($p->bl_date) }}</td>
                                            <td class="text-end text-nowrap fw-semibold">{{ $cur($p->currency_id) }} {{ Export::money($p->amount) }}</td>
                                            <td class="text-end">@if (adminCan('admin.commissioninvoice.create'))<a href="{{ route('admin.commissioninvoice.create', array_filter(['order_id' => $p->order_id, 'shipment_id' => $p->shipment_id, 'payer_id' => $p->payer_id])) }}" class="btn btn-outline-primary btn-sm">@lang('Bill It')</a>@endif</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-globe2"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Export Money to Come')</h5>
                            <div class="erp-sub">@lang('Final commercial invoices on shipped goods whose money has not fully come, by the EXP money due date (4 months from shipment, D07).')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($toCome->isEmpty())
                            <div class="text-muted small">@lang('All export money has come.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr><th>@lang('Invoice')</th><th>@lang('Buyer')</th><th class="text-end">@lang('Still to Come')</th><th>@lang('EXP')</th><th></th></tr></thead>
                                    <tbody>
                                    @foreach ($toCome as $c)
                                        <tr>
                                            <td>{!! $link('admin.commercialinvoice.show', $c->id, $c->code) !!}<div>@if ($c->ours)<span class="badge bg-primary">@lang('Ours')</span>@else<span class="badge bg-light text-dark border">@lang('Factory\'s (tracking)')</span>@endif</div></td>
                                            <td>{{ $c->buyer }}</td>
                                            <td class="text-end text-nowrap fw-semibold">{{ $cur($c->currency_id) }} {{ Export::money($c->open) }}<div class="small text-muted">{{ __('of :t', ['t' => Export::money($c->total)]) }}</div></td>
                                            <td><span class="badge bg-{{ $c->color }}">{{ $c->state_label }}</span><div class="small text-muted">{{ $c->exp_no }} @if ($c->repatriation_due_on)· {{ __('due :d', ['d' => $d($c->repatriation_due_on)]) }}@endif</div></td>
                                            <td class="text-end">@if (adminCan('admin.realization.create'))<a href="{{ route('admin.realization.create', ['commercial_invoice_id' => $c->id, 'realized_amount' => $c->open]) }}" class="btn btn-outline-primary btn-sm">@lang('Money Came')</a>@endif</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-diagram-3"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Received, Not Yet Shared Out')</h5>
                            <div class="erp-sub">@lang('Export money in our account still to be shared to ERQ, BTB bills, loans, factories and commission.')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($unshared->isEmpty())
                            <div class="text-muted small">@lang('All money received is shared out.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr><th>@lang('Money Received')</th><th>@lang('Invoice')</th><th>@lang('Value Date')</th><th class="text-end">@lang('Left to Share')</th></tr></thead>
                                    <tbody>
                                    @foreach ($unshared as $r)
                                        <tr>
                                            <td>{!! $link('admin.realization.show', $r->id, $r->code) !!}</td>
                                            <td>{{ $r->ci }}</td>
                                            <td class="text-nowrap">{{ $d($r->value_on) }}</td>
                                            <td class="text-end text-nowrap fw-semibold">{{ $cur($r->currency_id) }} {{ Export::money($r->left) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-bar-chart-steps"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Commission Ageing')</h5>
                            <div class="erp-sub">@lang('Open commission by payer and days past due.')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse ($ageing as $a)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small"><span class="fw-semibold">{{ $a['code'] ?: $a['name'] }}</span><span>{{ $cur($a['currency_id']) }} {{ Export::money($a['total']) }}</span></div>
                                <div class="d-flex gap-1 small text-muted flex-wrap">
                                    <span class="badge bg-light text-dark border">{{ __('Not due :a', ['a' => Export::money($a['b0'])]) }}</span>
                                    <span class="badge {{ $a['b30'] > 0 ? 'bg-warning text-dark' : 'bg-light text-dark border' }}">{{ __('1-30 :a', ['a' => Export::money($a['b30'])]) }}</span>
                                    <span class="badge {{ $a['b60'] > 0 ? 'bg-danger' : 'bg-light text-dark border' }}">{{ __('31-60 :a', ['a' => Export::money($a['b60'])]) }}</span>
                                    <span class="badge {{ $a['b90'] > 0 ? 'bg-danger' : 'bg-light text-dark border' }}">{{ __('60+ :a', ['a' => Export::money($a['b90'])]) }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="text-muted small">@lang('No commission is open.')</div>
                        @endforelse
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-building"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Factories to Pay')</h5>
                            <div class="erp-sub">@lang('Factory price we owe on pass-through orders (D04).')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse ($payables as $p)
                            <div class="d-flex justify-content-between small mb-2">
                                <span>{!! $link('admin.factorypayable.show', $p->id, $p->code) !!} · {{ $p->factory }}<div class="text-muted">{{ $p->oid }} @if ($p->due_on)· {{ __('due :d', ['d' => $d($p->due_on)]) }}@endif</div></span>
                                <span class="fw-semibold text-nowrap {{ $p->due_on && Carbon::parse($p->due_on)->lt(now()->startOfDay()) ? 'text-danger' : '' }}">{{ $cur($p->currency_id) }} {{ Export::money($p->open) }}</span>
                            </div>
                        @empty
                            <div class="text-muted small">@lang('Nothing owed to a factory.')</div>
                        @endforelse
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-exclamation-octagon"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Open Buyer Claims')</h5>
                            <div class="erp-sub">@lang('Claims still open or agreed but not settled.')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse ($claims as $c)
                            <div class="d-flex justify-content-between small mb-2">
                                <span>{!! $link('admin.buyerclaim.show', $c->id, $c->code) !!} · {{ $c->buyer }}<div class="text-muted">{{ $c->oid }} · {{ __(Income::CLAIM_TYPES[$c->claim_type ?? ''] ?? (string) $c->claim_type) }}</div></span>
                                <span class="text-end text-nowrap">{!! Income::badge($c->stage, __(Income::CLAIM_STAGES[$c->stage ?? ''] ?? $c->stage)) !!}<div class="fw-semibold">{{ $cur($c->currency_id) }} {{ Export::money((float) $c->agreed_amount > 0 ? $c->agreed_amount : $c->claimed_amount) }}</div></span>
                            </div>
                        @empty
                            <div class="text-muted small">@lang('No open claim.')</div>
                        @endforelse
                    </div>
                </div>

                <div class="card mt-3" id="commission-rules">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-sliders"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Commission Rules')
                                <span class="badge bg-{{ $policy === 'at_shipment' ? 'info' : 'success' }} ms-1">{{ $policy === 'at_shipment' ? __('Income at shipment (IFRS 15)') : __('Income when received') }}</span>
                            </h5>
                            <div class="erp-sub">@lang('Agree the income rule with your auditor before changing it.')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (adminCan('admin.income.desk.settings'))
                            <form method="POST" action="{{ route('admin.income.desk.settings') }}">
                                @csrf
                                @foreach (\App\Http\Controllers\Admin\Realization\IncomeDeskController::SETTINGS as $key => [$label])
                                    @php $field = str_replace('.', '_', $key); @endphp
                                    <div class="mb-2">
                                        <label class="form-label small mb-1" for="{{ $field }}">{{ __($label) }}</label>
                                        @if ($key === 'commission.income_policy')
                                            <select class="form-select form-select-sm @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}">
                                                @foreach (Income::POLICIES as $k => $v)<option value="{{ $k }}" @selected(old($field, $settings[$key]) === $k)>{{ __($v) }}</option>@endforeach
                                            </select>
                                            <div class="form-text">@lang('When received (default, D05): commission is income only when the money comes; the invoice is a memo of what is owed. At shipment (IFRS 15): income when the goods ship, and any rate change on receipt is an exchange difference.')</div>
                                            <div class="form-text">টাকা পেলে (ডিফল্ট): কমিশনের টাকা হাতে এলে তবেই আয়; ইনভয়েস শুধু পাওনার হিসাব। শিপমেন্টে (IFRS 15): মাল শিপ হলেই আয়, পরে রেট বদলালে সেটা এক্সচেঞ্জ লাভ/ক্ষতি।</div>
                                        @else
                                            <input type="number" step="any" class="form-control form-control-sm @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $settings[$key]) }}">
                                        @endif
                                        @error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                                <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-check2"></i> @lang('Save Rules')</button>
                            </form>
                        @else
                            <ul class="small mb-0 ps-3">
                                @foreach (\App\Http\Controllers\Admin\Realization\IncomeDeskController::SETTINGS as $key => [$label])
                                    <li>{{ __($label) }}: <strong>{{ $key === 'commission.income_policy' ? __(Income::POLICIES[$settings[$key]] ?? $settings[$key]) : $settings[$key] }}</strong></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
