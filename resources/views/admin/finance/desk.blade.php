@extends('admin.layouts.app', ['title' => 'Finance Desk'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Export;
        use App\Support\Finance;
        use App\Support\Posting;
        use Carbon\Carbon;
        $bdt = fn ($v) => 'BDT ' . Export::money($v);
        $cards = [
            ['Export Bills Receivable', $bdt($totals->export_receivable), $totals->export_receivable < 0 ? __('Credit notes are more than buyers still owe, so buyers have this much to their credit') : __('Final invoices not yet paid by buyers'), 'bi-globe2', $totals->export_receivable > 0 ? 'info' : 'success'],
            ['Factories to Pay', $bdt($totals->factory_payable), __('BDT :a of buyer money still held for factories', ['a' => Export::money($totals->held)]), 'bi-building', $totals->factory_payable > 0 ? 'warning' : 'success'],
            ['Owed to Banks', $bdt($totals->bank_debt), __('BTB bills and packing credit / EDF'), 'bi-bank', $totals->bank_debt > 0 ? 'warning' : 'success'],
            ['Not Posted', count($problems), count($problems) ? __('Records the books are missing') : __('Every export record is in the books'), 'bi-exclamation-triangle', count($problems) ? 'danger' : 'success'],
        ];
        $d = fn ($v) => $v ? Carbon::parse($v)->format('d M Y') : '-';
        $balanced = abs($debit - $credit) < 0.005;
        $income = collect($profit)->where(0, 'income');
        $expense = collect($profit)->where(0, 'expense');
        $net = $income->sum(2) - $expense->sum(2);
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="row g-3">
            <div class="col-xl-8">
                {{-- ------------------------------------------------ not posted --}}
                <div class="card mt-3">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-exclamation-triangle"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Not in the Books')</h5>
                                <div class="erp-sub">@lang('Export records that could not post, or whose entry no longer matches the rules. Nothing half-posts: fix what is asked and post again.')</div>
                            </div>
                        </div>
                        @if (adminCan('admin.finance.desk.repost'))
                            <form method="POST" action="{{ route('admin.finance.desk.repost') }}">
                                @csrf
                                <button class="btn btn-primary btn-sm"><i class="bi bi-arrow-repeat"></i> @lang('Post Again')</button>
                            </form>
                        @endif
                    </div>
                    <div class="card-body">
                        @if (! $problems)
                            <div class="text-success small"><i class="bi bi-check2-circle"></i> @lang('Every commercial invoice, payable, commission, export money, BTB bill, loan, freight bill and claim is in the journal as the rules say.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr><th>@lang('Record')</th><th>@lang('Date')</th><th>@lang('What is needed')</th></tr></thead>
                                    <tbody>
                                    @foreach ($problems as $p)
                                        <tr>
                                            <td><span class="fw-semibold">{{ $p->ref }}</span><div class="small text-muted">{{ $p->label }}</div></td>
                                            <td class="text-nowrap">{{ $d($p->date) }}</td>
                                            <td class="small">{{ $p->reason }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ------------------------------------------------ month locks --}}
                <div class="card mt-3" id="months">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-calendar2-check"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Months') @if ($year)<span class="badge bg-light text-dark ms-1">{{ $year->name }}</span>@endif</h5>
                                <div class="erp-sub">@lang('Lock a month once its books are checked: nothing can be posted, changed or deleted in it after that, on any screen.')</div>
                            </div>
                        </div>
                        @if (adminCan('admin.periodlock.index'))<a href="{{ route('admin.periodlock.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history"></i> @lang('Lock History')</a>@endif
                    </div>
                    <div class="card-body">
                        @if (! $year)
                            <div class="text-muted small">@lang('No financial year is set up yet.')</div>
                        @else
                            <div class="row g-2">
                                @foreach ($months as $m)
                                    <div class="col-6 col-md-4 col-lg-3">
                                        <div class="border rounded p-2 h-100 {{ $m->lock ? 'bg-light' : '' }}">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="fw-semibold">{{ $m->label }}</span>
                                                @if ($m->lock)<i class="bi bi-lock-fill text-secondary" title="@lang('Locked')"></i>@elseif ($m->started)<i class="bi bi-unlock text-success" title="@lang('Open')"></i>@endif
                                            </div>
                                            <div class="small text-muted">{{ __(':n entries', ['n' => $m->entries]) }}</div>
                                            @if ($m->lock)
                                                <div class="small text-muted">{{ __('by :b, :d', ['b' => $m->lock->by ?: '-', 'd' => $d($m->lock->locked_at)]) }}</div>
                                                @if (adminCan('admin.periodlock.destroy'))
                                                    <form method="POST" action="{{ route('admin.periodlock.destroy', $m->lock->id) }}" class="mt-1" onsubmit="return confirm('{{ __('Unlock :m? Entries can be changed in it again.', ['m' => $m->label]) }}')">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-link btn-sm p-0">@lang('Unlock')</button>
                                                    </form>
                                                @endif
                                            @elseif ($m->started && adminCan('admin.periodlock.create'))
                                                <a href="{{ route('admin.periodlock.create', ['financial_year_id' => $year->id, 'month' => $m->month, 'return_to' => route('admin.finance.desk')]) }}" class="btn btn-link btn-sm p-0 mt-1">@lang('Lock')</a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ------------------------------------------------ foreign balances --}}
                <div class="card mt-3" id="revaluation">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-currency-exchange"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Foreign Balances on') {{ $d($on) }}</h5>
                                <div class="erp-sub">@lang('Dollar (and other) balances at the rate on that day, against what the books carry. A revaluation books the difference and reverses on the 1st of the next month (IAS 21).')</div>
                            </div>
                        </div>
                        <form method="GET" class="d-flex gap-1">
                            <input type="date" name="on" value="{{ $on }}" class="form-control form-control-sm" aria-label="@lang('Date')">
                            <button class="btn btn-outline-secondary btn-sm">@lang('Show')</button>
                        </form>
                    </div>
                    <div class="card-body">
                        @if ($settings['finance.fx_revaluation'] !== 'on')
                            <div class="text-muted small">@lang('Month-end revaluation is turned off in the settings.')</div>
                        @elseif (! $foreign)
                            <div class="text-muted small">@lang('No foreign currency balance on this date.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0 small">
                                    <thead class="table-light"><tr>
                                        <th>@lang('Ledger')</th><th class="text-end">@lang('Balance')</th><th class="text-end">@lang('In the Books')</th><th class="text-end">@lang('Rate')</th><th class="text-end">@lang('Gain / Loss')</th><th></th>
                                    </tr></thead>
                                    <tbody>
                                    @foreach ($foreign as $f)
                                        @php $done = $revalued[$f->ledger_account_id . '-' . $f->currency_id] ?? null; @endphp
                                        <tr>
                                            <td style="white-space:normal;min-width:9rem"><span class="fw-semibold">{{ $f->code }}</span> {{ $f->name }}</td>
                                            <td class="text-end text-nowrap">{{ $f->currency }} {{ Export::money($f->fc) }}</td>
                                            <td class="text-end">{{ Export::money($f->book) }}</td>
                                            <td class="text-end">{{ $f->rate === null ? __('no rate') : rtrim(rtrim(number_format($f->rate, 4), '0'), '.') }}</td>
                                            <td class="text-end fw-semibold {{ ($f->difference ?? 0) < 0 ? 'text-danger' : 'text-success' }}" title="{{ $f->revalued === null ? '' : __('At the rate: :a', ['a' => Export::money($f->revalued)]) }}">{{ $f->difference === null ? '-' : Export::money($f->difference) }}</td>
                                            <td class="text-end">
                                                @if ($done)
                                                    <span class="badge bg-success-subtle text-success-emphasis">@lang('Revalued')</span>
                                                @elseif ($f->rate !== null && abs($f->difference) >= 0.01 && adminCan('admin.fxrevaluation.create'))
                                                    <a href="{{ route('admin.fxrevaluation.create', ['revalued_on' => $on, 'currency_id' => $f->currency_id, 'ledger_account_id' => $f->ledger_account_id, 'rate' => $f->rate, 'return_to' => route('admin.finance.desk', ['on' => $on])]) }}" class="btn btn-outline-primary btn-sm px-2 py-0">@lang('Revalue')</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ------------------------------------------------ recent postings --}}
                <div class="card mt-3">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-journal-text"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Latest Export Postings')</h5>
                            <div class="erp-sub">@lang('Written by the posting rules; open one to see its lines.')</div>
                        </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse ($recent as $e)
                            <div class="d-flex justify-content-between small mb-2">
                                <span>@if (adminCan('admin.journal.show'))<a href="{{ route('admin.journal.show', $e->id) }}" class="fw-semibold">{{ $e->entry_no }}</a>@else<span class="fw-semibold">{{ $e->entry_no }}</span>@endif
                                    · {{ $e->narration }}<div class="text-muted">{{ $d($e->date) }} · {{ __(Posting::SOURCE_LABELS[$e->source_type ?? ''] ?? $e->source_type) }}</div></span>
                                <span class="fw-semibold text-nowrap">{{ Export::money($e->total) }}</span>
                            </div>
                        @empty
                            <div class="text-muted small">@lang('Nothing posted yet.')</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                {{-- ------------------------------------------------ balance check --}}
                <div class="card mt-3">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-check2-square"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Books Balance')</h5>
                            <div class="erp-sub">@lang('Every debit in the journal against every credit.')</div>
                        </div>
                        </div>
                    </div>
                    <div class="card-body small">
                        <div class="d-flex justify-content-between"><span>@lang('Debits')</span><span class="fw-semibold">{{ Export::money($debit) }}</span></div>
                        <div class="d-flex justify-content-between"><span>@lang('Credits')</span><span class="fw-semibold">{{ Export::money($credit) }}</span></div>
                        <div class="mt-2 {{ $balanced ? 'text-success' : 'text-danger' }}"><i class="bi {{ $balanced ? 'bi-check2-circle' : 'bi-x-circle' }}"></i>
                            {{ $balanced ? __('Debits equal credits.') : __('Out by :a. Tell the accountant.', ['a' => Export::money($debit - $credit)]) }}</div>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            @if (adminCan('admin.journal.index'))<a href="{{ route('admin.journal.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Journal')</a>@endif
                            @if (adminCan('admin.finance.orderprofit'))<a href="{{ route('admin.finance.orderprofit') }}" class="btn btn-outline-secondary btn-sm">@lang('Order Profit')</a>@endif
                            @if (adminCan('admin.postingrule.index'))<a href="{{ route('admin.postingrule.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Posting Rules')</a>@endif
                        </div>
                    </div>
                </div>

                {{-- ------------------------------------------------ export P&L --}}
                <div class="card mt-3">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-graph-up-arrow"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Export Income & Costs')</h5>
                            <div class="erp-sub">{{ $d($from) }} – {{ $d($to) }}. @lang('Also in the Profit & Loss report.')</div>
                        </div>
                        </div>
                    </div>
                    <div class="card-body small">
                        @forelse ($profit as [$kind, $label, $amount])
                            <div class="d-flex justify-content-between mb-1"><span>{{ __(\Illuminate\Support\Str::after($label, 'Export: ')) }}</span>
                                <span class="text-nowrap {{ $kind === 'expense' ? 'text-danger' : '' }}">{{ $kind === 'expense' ? '-' : '' }}{{ Export::money($amount) }}</span></div>
                        @empty
                            <div class="text-muted">@lang('Nothing earned or spent on exports in this year yet.')</div>
                        @endforelse
                        @if ($profit)
                            <div class="d-flex justify-content-between border-top pt-1 mt-1 fw-semibold"><span>@lang('Net')</span><span class="{{ $net < 0 ? 'text-danger' : 'text-success' }}">{{ Export::money($net) }}</span></div>
                        @endif
                    </div>
                </div>

                {{-- ------------------------------------------------ rule gaps --}}
                <div class="card mt-3">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-diagram-2"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Posting Rules')</h5>
                            <div class="erp-sub">@lang('Which ledger each event debits and credits. Check them with your auditor once.')</div>
                        </div>
                        </div>
                    </div>
                    <div class="card-body small">
                        @if (! $gaps)
                            <div class="text-success"><i class="bi bi-check2-circle"></i> {{ __('All :n events have a rule for both kinds of business.', ['n' => count(Finance::EVENTS)]) }}</div>
                        @else
                            @foreach ($gaps as $g)
                                <div class="mb-1"><span class="text-danger">{{ __($g->why) }}</span>: {{ __($g->label) }} <span class="text-muted">({{ __($g->model) }}{{ $g->path ? ', ' . __($g->path) : '' }})</span></div>
                            @endforeach
                        @endif
                        @if (adminCan('admin.postingrule.index'))<a href="{{ route('admin.postingrule.index') }}" class="btn btn-outline-primary btn-sm mt-2">@lang('See the Rules')</a>@endif
                    </div>
                </div>

                {{-- ------------------------------------------------ settings --}}
                <div class="card mt-3" id="finance-settings">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-sliders"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Finance Settings')</h5>
                            <div class="erp-sub">@lang('Changes are kept in the audit log.')</div>
                        </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (adminCan('admin.finance.desk.settings'))
                            <form method="POST" action="{{ route('admin.finance.desk.settings') }}">
                                @csrf
                                @foreach (Finance::SETTINGS as $key => [$label])
                                    @php $field = str_replace('.', '_', $key); @endphp
                                    <div class="mb-2">
                                        <label class="form-label small mb-1" for="{{ $field }}">{{ __($label) }}</label>
                                        @if ($key === 'finance.order_sales')
                                            <select class="form-select form-select-sm @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}">
                                                @foreach (Finance::ORDER_SALES as $k => $v)<option value="{{ $k }}" @selected(old($field, $settings[$key]) === $k)>{{ __($v) }}</option>@endforeach
                                            </select>
                                            <div class="form-text">@lang('Export flow (default): an order posts nothing itself; a final commercial invoice books the export bill, and commission books income as the Commission Desk rule says. Old way: each order books BDT sales when saved, as before this module.')</div>
                                            <div class="form-text">এক্সপোর্ট ফ্লো (ডিফল্ট): অর্ডার নিজে কিছু পোস্ট করে না; ফাইনাল কমার্শিয়াল ইনভয়েস রপ্তানি বিল বুক করে, কমিশন আয় হয় কমিশন ডেস্কের নিয়মে। পুরনো নিয়ম: প্রতিটা অর্ডার সেভ হলেই টাকায় বিক্রি বুক হয়।</div>
                                        @elseif ($key === 'finance.fx_revaluation')
                                            <select class="form-select form-select-sm @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}">
                                                <option value="on" @selected(old($field, $settings[$key]) === 'on')>@lang('On')</option>
                                                <option value="off" @selected(old($field, $settings[$key]) === 'off')>@lang('Off')</option>
                                            </select>
                                        @else
                                            <input type="number" step="1" min="0" max="31" class="form-control form-control-sm @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $settings[$key]) }}">
                                        @endif
                                        @error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                                <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-check2"></i> @lang('Save Settings')</button>
                            </form>
                        @else
                            <ul class="small mb-0 ps-3">
                                @foreach (Finance::SETTINGS as $key => [$label])
                                    <li>{{ __($label) }}: <strong>{{ $key === 'finance.order_sales' ? __(Finance::ORDER_SALES[$settings[$key]] ?? $settings[$key]) : $settings[$key] }}</strong></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
