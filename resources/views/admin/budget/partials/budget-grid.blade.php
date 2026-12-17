{{--
    A budget's monthly lines (design 7.14, S50): the grid to fill while it is a draft, approval by a second user,
    a copy as a new version, and budget against actual to a month. Expects $item (the budget).
--}}
@php
    use App\Support\Budget;
    use App\Support\Export;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\DB;

    $b = (object) $item->getAttributes();
    $months = Budget::months($b);
    $lines = Budget::lines((int) $b->id);
    $ledgerList = Budget::ledgers();
    $ledgers = $ledgerList->keyBy('id');
    $draft = $b->stage === 'Draft';
    $upto = (int) request('upto') ?: Budget::monthIndex($b, now()->toDateString());
    $report = Budget::report($b, $upto);
    $years = DB::table('financial_years')->orderByDesc('start_date')->get(['id', 'name']);
    $rows = collect($lines)->keys()->map(fn ($id) => $ledgers[$id] ?? DB::table('ledger_accounts')->where('id', $id)->first(['id', 'code', 'name', 'type']))
        ->filter()->sortBy(fn ($l) => ($l->type === 'Income' ? '0' : '1').$l->code)->values();
    $m = fn ($v) => Export::money($v);
    $isMaker = (int) $b->entry_id === (int) auth('admin')->id();
    $tot = $report['totals'];
    $approver = $b->approved_by ? DB::table('admins')->where('id', $b->approved_by)->value('name') : null;
@endphp

<div class="card mb-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <span class="erp-icon"><i class="bi bi-pie-chart"></i></span>
            <div>
                <h5 class="erp-title">{{ $b->name }} <span class="badge bg-{{ Budget::STAGES[$b->stage ?? ''] ?? 'secondary' }} ms-1">@lang($b->stage)</span></h5>
                <div class="erp-sub">
                    {{ Budget::scopeLabel($b) }} · {{ optional(Budget::year($b->financial_year_id))->name }} · @lang('Version') {{ $b->version }}
                    @if ($b->stage !== 'Draft' && $approver) · @lang('Approved by :n on :d', ['n' => $approver, 'd' => Carbon::parse($b->approved_at)->format('d M Y')]) @endif
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($draft && adminCan('admin.budgetdesk.approve'))
                @if ($isMaker)
                    <span class="small text-muted align-self-center">@lang('Another user approves this budget.')</span>
                @else
                    <form method="POST" action="{{ route('admin.budgetdesk.approve', $b->id) }}">
                        @csrf
                        <button class="btn btn-success btn-sm" @disabled(! $lines)><i class="bi bi-check2-circle"></i> @lang('Approve')</button>
                    </form>
                @endif
            @endif
            @if (adminCan('admin.budgetdesk.copy'))
                <form method="POST" action="{{ route('admin.budgetdesk.copy', $b->id) }}">
                    @csrf
                    <button class="btn btn-outline-primary btn-sm"><i class="bi bi-files"></i> @lang('Copy as New Version')</button>
                </form>
            @endif
            @if (adminCan('admin.budgetdesk.report'))
                <a href="{{ route('admin.budgetdesk.report', ['year' => $b->financial_year_id]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-bar-chart"></i> @lang('All Budgets')</a>
            @endif
        </div>
    </div>
    @php $gridErrors = collect(['budget', 'amt', 'amt.*', 'year.*', 'add_ledger_id', 'add_amount', 'source_year_id', 'pct'])->flatMap(fn ($f) => $errors->get($f))->flatten()->unique(); @endphp
    @if ($gridErrors->isNotEmpty())
        <div class="alert alert-danger small m-3 mb-0" role="alert" id="budget-errors">
            @foreach ($gridErrors as $e)<div><i class="bi bi-exclamation-circle"></i> {{ $e }}</div>@endforeach
        </div>
    @endif
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="border rounded p-2 text-center"><div class="small text-muted">@lang('Income budget (year)')</div><div class="fw-semibold">BDT {{ $m(Budget::total((int) $b->id, 'Income')) }}</div></div></div>
            <div class="col-md-4"><div class="border rounded p-2 text-center"><div class="small text-muted">@lang('Expense budget (year)')</div><div class="fw-semibold">BDT {{ $m(Budget::total((int) $b->id, 'Expense')) }}</div></div></div>
            <div class="col-md-4"><div class="border rounded p-2 text-center"><div class="small text-muted">@lang('Net (income less expense)')</div><div class="fw-semibold">BDT {{ $m(Budget::total((int) $b->id, 'Income') - Budget::total((int) $b->id, 'Expense')) }}</div></div></div>
        </div>

        @if ($draft && adminCan('admin.budgetdesk.lines'))
            <form method="POST" action="{{ route('admin.budgetdesk.lines', $b->id) }}" id="budget-grid">
                @csrf
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-2 erp-budget-grid">
                        <thead class="table-light">
                        <tr>
                            <th style="min-width:13rem">@lang('Ledger')</th>
                            @foreach ($months as [$mn, $label])<th class="text-end" style="min-width:6.5rem">{{ Carbon::parse($months[$loop->index][2])->format('M') }}</th>@endforeach
                            <th class="text-end" style="min-width:7rem">@lang('Year')</th>
                            <th style="min-width:8rem" title="@lang('Type a yearly amount to spread it evenly over the months.')">@lang('Spread yearly')</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($rows as $l)
                            <tr data-row>
                                <td style="white-space:normal"><span class="fw-semibold">{{ $l->code }}</span> {{ $l->name }} <span class="badge bg-light text-dark border">@lang($l->type)</span></td>
                                @foreach ($months as [$mn])
                                    <td><input type="number" step="0.01" min="0" name="amt[{{ $l->id }}][{{ $mn }}]" value="{{ old("amt.$l->id.$mn", isset($lines[$l->id][$mn]) ? (0 + $lines[$l->id][$mn]) : '') }}" class="form-control form-control-sm text-end px-1" aria-label="{{ $l->name }} {{ $mn }}"></td>
                                @endforeach
                                <td class="text-end fw-semibold" data-total>{{ $m(array_sum($lines[$l->id] ?? [])) }}</td>
                                <td><input type="number" step="0.01" min="0" name="year[{{ $l->id }}]" value="{{ old("year.$l->id") }}" class="form-control form-control-sm text-end px-1" placeholder="@lang('yearly')" aria-label="@lang('Spread yearly')"></td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($months) + 3 }}" class="text-muted">@lang('No lines yet. Add a ledger below, or fill from another year\'s actuals.')</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small mb-1" for="add_ledger_id">@lang('Add a ledger')</label>
                        <select name="add_ledger_id" id="add_ledger_id" class="form-select form-select-sm select2" data-placeholder="@lang('Choose an income or expense ledger')">
                            <option value="">@lang('Choose an income or expense ledger')</option>
                            @foreach ($ledgerList->whereNotIn('id', array_keys($lines)) as $l)
                                <option value="{{ $l->id }}" @selected(old('add_ledger_id') == $l->id)>{{ $l->code }} {{ $l->name }} ({{ __($l->type) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="add_amount">@lang('Yearly amount (BDT)')</label>
                        <input type="number" step="0.01" min="0" name="add_amount" id="add_amount" value="{{ old('add_amount') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 text-md-end">
                        <button class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> @lang('Save Budget')</button>
                    </div>
                </div>
                <div class="small text-muted mt-2">@lang('A row of zeros is taken off when saved. Amounts are in BDT. Only a draft changes; once approved, copy it as a new version to change it.')</div>
            </form>

            @if (adminCan('admin.budgetdesk.fill'))
                <form method="POST" action="{{ route('admin.budgetdesk.fill', $b->id) }}" class="row g-2 align-items-end border-top pt-3 mt-3">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label small mb-1" for="source_year_id">@lang('Fill from the actuals of')</label>
                        <select name="source_year_id" id="source_year_id" class="form-select form-select-sm">
                            @foreach ($years as $y)<option value="{{ $y->id }}" @selected($y->id != $b->financial_year_id && ! old('source_year_id'))>{{ $y->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="pct">@lang('Change (%)')</label>
                        <input type="number" step="0.01" min="-100" max="1000" name="pct" id="pct" value="{{ old('pct', 0) }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 text-md-end">
                        <button class="btn btn-outline-primary btn-sm"><i class="bi bi-magic"></i> @lang('Fill from Actuals')</button>
                    </div>
                    <div class="col-12 small text-muted">@lang('Each ledger with income or expense in that year (for this branch or cost center) replaces its row, month by month; other rows stay.')</div>
                </form>
            @endif
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light">
                    <tr><th>@lang('Ledger')</th>@foreach ($months as [$mn, $label])<th class="text-end">{{ Carbon::parse($months[$loop->index][2])->format('M') }}</th>@endforeach<th class="text-end">@lang('Year')</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($rows as $l)
                        <tr>
                            <td style="white-space:normal"><span class="fw-semibold">{{ $l->code }}</span> {{ $l->name }}</td>
                            @foreach ($months as [$mn])<td class="text-end">{{ isset($lines[$l->id][$mn]) ? $m($lines[$l->id][$mn]) : '' }}</td>@endforeach
                            <td class="text-end fw-semibold">{{ $m(array_sum($lines[$l->id] ?? [])) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($months) + 2 }}" class="text-muted">@lang('No lines.')</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="card mb-3" id="budget-actual">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <span class="erp-icon"><i class="bi bi-bar-chart-line"></i></span>
            <div>
                <h5 class="erp-title">@lang('Budget against Actual')</h5>
                <div class="erp-sub">@lang('From the start of the year to the end of :m. Actual is what the books hold on the same ledgers:', ['m' => $report['label']]) {{ $b->cost_center_id ? __('lines tagged with this cost center.') : ($b->branch_id ? __('entries of this branch.') : __('the whole company.')) }}</div>
            </div>
        </div>
        <form method="GET" class="d-flex gap-2 align-items-center">
            <label class="small text-muted" for="upto">@lang('Up to')</label>
            <select name="upto" id="upto" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach ($months as $i => $mm)<option value="{{ $i + 1 }}" @selected($report['upto'] === $i + 1)>{{ $mm[1] }}</option>@endforeach
            </select>
        </form>
    </div>
    <div class="card-body">
        @include('admin.budget.partials.actual-table', ['report' => $report])
    </div>
</div>

@push('script')
<script>
    (function () {
        const grid = document.getElementById('budget-grid');
        if (!grid) return;
        const fmt = v => v.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        grid.addEventListener('input', e => {
            const row = e.target.closest('[data-row]');
            if (!row) return;
            let t = 0;
            row.querySelectorAll('input[name^="amt"]').forEach(i => t += parseFloat(i.value || 0));
            row.querySelector('[data-total]').textContent = fmt(t);
        });
    })();
</script>
@endpush
