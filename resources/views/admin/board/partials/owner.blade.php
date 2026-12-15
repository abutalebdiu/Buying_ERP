{{--
    The owner's first screen (tab "Overview"): what came in, what is owed both ways, cash,
    the order book and shipments; then what needs someone today, each with a link; then
    the 12-month picture, top buyers and how factories ship on time. Figures in BDT.
--}}
@php
    use App\Support\Board;
    $c = $data['cards'];
    $cards = [
        ['Money In This Month', 'BDT '.$m($c['in']['bdt']), __('Export BDT :e · Commission BDT :c', ['e' => $m($c['in']['export']), 'c' => $m($c['in']['commission'])]), 'bi-box-arrow-in-down', 'success'],
        ['Money to Receive', 'BDT '.$m($c['receivable']['bdt']), $c['receivable']['overdue_n'] ? __('BDT :a overdue on :n invoice(s)', ['a' => $m($c['receivable']['overdue_bdt']), 'n' => $c['receivable']['overdue_n']]) : __('Nothing overdue · export money to come BDT :t', ['t' => $m($c['receivable']['to_come'])]), 'bi-cash-coin', $c['receivable']['overdue_n'] ? 'danger' : 'info'],
        ['To Pay in 30 Days', 'BDT '.$m($c['payable']['bdt']), __('BTB bills BDT :b · factories BDT :f', ['b' => $m($c['payable']['btb']), 'f' => $m($c['payable']['factory'])]), 'bi-box-arrow-up', $c['payable']['bdt'] > $c['cash']['bdt'] ? 'danger' : 'warning'],
        ['Cash and Bank Now', 'BDT '.$m($c['cash']['bdt']), __(':n account(s), foreign money at today\'s rate', ['n' => $c['cash']['n']]), 'bi-bank', 'primary'],
    ];
@endphp
@include('admin.commercial.partials.cards')

@php
    $cards = [
        ['Order Book (Open)', 'BDT '.$m($c['open']['bdt']), __(':n order(s) confirmed or in production', ['n' => $c['open']['n']]), 'bi-journal-check', 'primary'],
        ['Orders Confirmed', 'BDT '.$m($c['orders']['bdt']), __(':n order(s) in :m', ['n' => $c['orders']['n'], 'm' => $monthLabel]), 'bi-bag-check', 'info'],
        ['Shipments Due in 14 Days', $c['due']['n'], __('Not shipped yet, ETD within 14 days'), 'bi-calendar-week', 'warning'],
        ['Late Shipments', $c['due']['late'], __('ETD passed, not shipped'), 'bi-exclamation-octagon', $c['due']['late'] ? 'danger' : 'success'],
    ];
@endphp
<div class="mt-3">@include('admin.commercial.partials.cards')</div>

<div class="row g-3 mt-0">
    <div class="col-xl-4">
        <div class="card h-100" id="owner-attention">
            <div class="card-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-bell"></i></span>
                    <div><h5 class="erp-title">@lang('Needs Attention')</h5><div class="erp-sub">@lang('As of today. Click a line to open the list.')</div></div>
                </div>
            </div>
            <div class="card-body">
                @if (empty($data['attention']))
                    <div class="text-success small"><i class="bi bi-check2-circle"></i> @lang('Nothing needs attention today.')</div>
                @else
                    <div class="list-group list-group-flush small">
                        @foreach ($data['attention'] as [$label, $n, $tone, $route, $params])
                            @php $open = \Illuminate\Support\Facades\Route::has($route) && ($route === 'admin.myapprovals.index' || adminCan($route)); @endphp
                            <{{ $open ? 'a href='.route($route, $params) : 'div' }} class="list-group-item {{ $open ? 'list-group-item-action' : '' }} d-flex justify-content-between align-items-center px-0">
                                <span><i class="bi bi-circle-fill text-{{ $tone }} me-2" style="font-size:.5rem;vertical-align:middle"></i>{{ __($label) }}</span>
                                <span class="badge bg-{{ $tone }} rounded-pill">{{ $n }}</span>
                            </{{ $open ? 'a' : 'div' }}>
                        @endforeach
                    </div>
                @endif
                @if ($data['bank_n'])
                    <div class="small text-muted mt-3">@lang(':n document set(s) at the bank waiting for acceptance, BDT :a.', ['n' => $data['bank_n'], 'a' => $m($data['bank_bdt'])])</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card h-100" id="owner-flow">
            <div class="card-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    <div><h5 class="erp-title">@lang('Money In and Out, Last 12 Months')</h5><div class="erp-sub">@lang('From the bank and cash books; transfers between our own accounts left out. The line is commission received.')</div></div>
                </div>
            </div>
            <div class="card-body"><div id="ownerFlowChart" style="min-height:300px"></div></div>
        </div>
    </div>
</div>

<div class="row g-3 mt-0">
    <div class="col-xl-4">
        <div class="card h-100" id="owner-buyers">
            <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-people"></i></span>
                <div><h5 class="erp-title">@lang('Top Buyers This Year')</h5><div class="erp-sub">@lang('By orders confirmed, :y to date', ['y' => substr($month, 0, 4)])</div></div></div></div>
            <div class="card-body">
                @if ($data['buyers']->isEmpty())
                    <div class="text-muted small">@lang('No orders confirmed this year yet.')</div>
                @else
                    @php $top = max(1, (float) $data['buyers']->max('bdt')); @endphp
                    @foreach ($data['buyers'] as $b)
                        <div class="small mb-2">
                            <div class="d-flex justify-content-between"><span>{{ $b->buyer }} <span class="text-muted">{{ $b->code }}</span></span><strong>BDT {{ $m($b->bdt) }}</strong></div>
                            <div class="progress" style="height:6px"><div class="progress-bar bg-primary" style="width: {{ round($b->bdt / $top * 100) }}%"></div></div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100" id="owner-factories">
            <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-buildings"></i></span>
                <div><h5 class="erp-title">@lang('Factories Shipping on Time')</h5><div class="erp-sub">@lang('Shipments in the last 12 months that left by the due date (delivery ETD, else the ship date on the order line).')</div></div></div></div>
            <div class="card-body">
                @if ($data['factories']->isEmpty())
                    <div class="text-muted small">@lang('No shipments with a due date in the last 12 months.')</div>
                @else
                    @foreach ($data['factories'] as $f)
                        @php $tone = $f->pct >= 90 ? 'success' : ($f->pct >= 70 ? 'warning' : 'danger'); @endphp
                        <div class="small mb-2">
                            <div class="d-flex justify-content-between"><span>{{ $f->factory }} <span class="text-muted">{{ $f->code }}</span></span><strong class="text-{{ $tone }}">{{ number_format($f->pct, 1) }}%</strong></div>
                            <div class="progress" style="height:6px"><div class="progress-bar bg-{{ $tone }}" style="width: {{ $f->pct }}%"></div></div>
                            <div class="text-muted">@lang(':o of :n shipment(s) on time', ['o' => $f->on, 'n' => $f->n])</div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100" id="owner-budget">
            <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pie-chart"></i></span>
                <div><h5 class="erp-title">@lang('Spending Against Budget')</h5><div class="erp-sub">@lang('Expenses this financial year to date.')</div></div></div></div>
            <div class="card-body small">
                @if (! $data['budget'])
                    <div class="text-muted">@lang('No approved budget for this year yet.')
                        @if (adminCan('admin.budget.index'))<a href="{{ route('admin.budget.index') }}">@lang('Budgets')</a>@endif
                    </div>
                @else
                    @php $b = $data['budget']; $tone = $b->pct === null ? 'secondary' : ($b->pct > 100 ? 'danger' : ($b->pct > 85 ? 'warning' : 'success')); @endphp
                    <div class="mb-1">{{ $b->label }}</div>
                    <div class="d-flex justify-content-between"><span>@lang('Spent')</span><strong>BDT {{ $m($b->actual) }}</strong></div>
                    <div class="d-flex justify-content-between"><span>@lang('Budget')</span><strong>BDT {{ $m($b->budget) }}</strong></div>
                    <div class="progress my-2" style="height:8px"><div class="progress-bar bg-{{ $tone }}" style="width: {{ min(100, (float) $b->pct) }}%"></div></div>
                    <div class="text-{{ $tone }}">{{ $b->pct === null ? '—' : number_format($b->pct, 1).'%' }} @if ($b->over) · @lang(':n line(s) over budget', ['n' => $b->over]) @endif</div>
                @endif
            </div>
        </div>
    </div>
</div>

@include('admin.board.partials.home')

@push('script-lib')
    <script src="{{ assetv('assets/admin/js/apexcharts.min.js') }}"></script>
@endpush
@push('script')
    <script>
        (function () {
            const f = @json($data['flow']);
            const el = document.getElementById('ownerFlowChart');
            if (!el || typeof ApexCharts === 'undefined') return;
            const short = v => (Math.abs(v) >= 1e6 ? (v / 1e6).toFixed(1) + 'M' : (Math.abs(v) >= 1e3 ? (v / 1e3).toFixed(0) + 'K' : v));
            new ApexCharts(el, {
                chart: {type: 'line', height: 300, toolbar: {show: false}, fontFamily: 'inherit'},
                series: [
                    {name: @json(__('Money in')), type: 'column', data: f.in},
                    {name: @json(__('Money out')), type: 'column', data: f.out},
                    {name: @json(__('Commission received')), type: 'line', data: f.commission}
                ],
                stroke: {width: [0, 0, 3], curve: 'smooth'},
                xaxis: {categories: f.labels},
                yaxis: {labels: {formatter: short}},
                dataLabels: {enabled: false},
                colors: ['#16a34a', '#dc2626', '#4f46e5'],
                plotOptions: {bar: {columnWidth: '55%', borderRadius: 3}},
                tooltip: {shared: true, intersect: false, y: {formatter: v => 'BDT ' + Number(v).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}},
                legend: {position: 'top'}
            }).render();
        })();
    </script>
@endpush
