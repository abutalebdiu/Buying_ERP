{{--
    An inspection's state (design 7.7): the sample the AQL plan asks for, the defects found against the
    accept / reject numbers (ISO 2859-1, single sampling, normal), and the Finish button that fixes the
    result. A failed inspection points to its corrective actions. Expects $item (the inspection).
--}}
@php
    use App\Support\Qc;
    use Illuminate\Support\Facades\DB;

    $plan = $item->samplingPlan();
    $finished = $item->result !== null;
    $found = ['critical' => (int) $item->critical, 'major' => (int) $item->major, 'minor' => (int) $item->minor];
    $total = array_sum($found);
    $order = DB::table('orders')->where('id', $item->order_id)->first(['id', 'oid', 'order_status']);
    $finisher = $item->finished_by ? DB::table('admins')->where('id', $item->finished_by)->value('name') : null;
    $openCapas = DB::table('capas')->where('inspection_id', $item->id)->whereNull('deleted_at')->whereNull('closed_on')->count();
    $allCapas = DB::table('capas')->where('inspection_id', $item->id)->whereNull('deleted_at')->count();
    $levelName = $item->aqlPlan ? (config('crud.column_options.aql_plans.inspection_level')[$item->aqlPlan->inspection_level ?? ''] ?? $item->aqlPlan->inspection_level) : null;
    $resultColor = $finished ? (Qc::RESULT_COLORS[$item->result ?? ''] ?? 'secondary') : 'warning';
@endphp

<div class="row g-3 mt-0">
    @foreach ([
        ['Result', $item->result_label, $finished ? \Carbon\Carbon::parse($item->finished_at)->format('d M Y') . ($finisher ? ' · ' . $finisher : '') : __('Add defects, then finish'), $finished ? ($item->result === 'pass' ? 'bi-patch-check' : 'bi-x-octagon') : 'bi-hourglass-split', $resultColor],
        ['Lot (pcs)', number_format((float) $item->lot_qty), Qc::deliveryLabel($item->order_delivery_id), 'bi-boxes', 'primary'],
        ['Sample', $plan ? number_format($plan['sample']) : '-', $plan ? ($plan['full'] ? __('Every piece (lot is small)') : __('Code letter :l · :level', ['l' => $plan['letter'], 'level' => __($levelName)])) : __('Choose an AQL plan'), 'bi-search', 'primary'],
        ['Defects Found', number_format($total), __(':c critical · :m major · :n minor', ['c' => $found['critical'], 'm' => $found['major'], 'n' => $found['minor']]), 'bi-bug', $total ? 'danger' : 'secondary'],
    ] as [$label, $value, $sub, $icon, $color])
        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0 border-start border-3 border-{{ $color }}">
                <div class="card-body py-3">
                    <div class="text-muted small text-uppercase"><i class="bi {{ $icon }}"></i> {{ __($label) }}</div>
                    <div class="fs-4 fw-semibold">{{ $value }}</div>
                    <div class="small text-muted">{{ $sub }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-clipboard2-check"></i></span>
            <h6 class="erp-title mb-0">@lang('Defects against the AQL plan')</h6>
            @if ($item->aqlPlan)
                <span class="badge bg-light text-dark">{{ $item->aqlPlan->name }}</span>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($order && adminCan('admin.ordermerch.show'))
                <a href="{{ route('admin.ordermerch.show', $order->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bag-check"></i> {{ $order->oid ?: __('Order') . ' #' . $order->id }}</a>
            @endif
            @if (! $finished && $plan && adminCan('admin.quality.finishinspection'))
                <form method="POST" action="{{ route('admin.quality.finishinspection', $item->id) }}"
                      onsubmit="return confirm('{{ __('Finish this inspection? The result is worked out from the defects and the inspection is then fixed.') }}')">@csrf
                    <button class="btn btn-sm btn-primary"><i class="bi bi-check2-square"></i> @lang('Finish Inspection')</button>
                </form>
            @endif
        </div>
    </div>
    <div class="card-body">
        @if ($plan)
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>@lang('Severity')</th><th class="text-end">@lang('AQL')</th><th class="text-end">@lang('Accept up to')</th><th class="text-end">@lang('Reject at')</th><th class="text-end">@lang('Found')</th><th>@lang('Verdict')</th></tr>
                    </thead>
                    <tbody>
                    @foreach (Qc::SEVERITIES as $key => $label)
                        @php($over = $found[$key] > $plan[$key]['ac'])
                        <tr>
                            <td class="fw-semibold">{{ __($label) }}</td>
                            <td class="text-end">{{ Qc::aqlLabel($plan[$key]['aql']) }}</td>
                            <td class="text-end">{{ $plan[$key]['ac'] }}</td>
                            <td class="text-end">{{ $plan[$key]['re'] }}</td>
                            <td class="text-end fw-semibold {{ $over ? 'text-danger' : '' }}">{{ $found[$key] }}</td>
                            <td>
                                @if ($over)
                                    <span class="badge bg-danger"><i class="bi bi-x-lg"></i> @lang('Over the limit')</span>
                                @else
                                    <span class="badge bg-success"><i class="bi bi-check-lg"></i> @lang('Within the limit')</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-muted">@lang('Choose an AQL plan and a lot qty to see the sample size and the limits.')</div>
        @endif

        @if (! $finished)
            <div class="small text-muted mt-3"><i class="bi bi-info-circle"></i>
                @lang('Check :n pieces and add each defect found below. Finish works out pass or fail; after that the inspection is fixed.', ['n' => $plan ? number_format($plan['sample']) : '-'])
            </div>
        @elseif ($item->result === 'fail')
            <div class="alert alert-danger d-flex gap-2 align-items-start mt-3 mb-0">
                <i class="bi bi-exclamation-triangle"></i>
                <div>
                    @if (! $allCapas)
                        @lang('This lot failed. Write the corrective action (CAPA) below: what went wrong, what the factory will do and by when.')
                    @elseif ($openCapas)
                        @lang(':n corrective action(s) still open. Close them before the lot is inspected again.', ['n' => $openCapas])
                    @else
                        @lang('All corrective actions are closed. The lot can be inspected again.')
                    @endif
                    @if ($item->type === 'final') <div class="small mt-1">@lang('The goods do not ship until a final inspection of this lot passes.')</div> @endif
                </div>
            </div>
        @else
            <div class="alert alert-success d-flex gap-2 align-items-center mt-3 mb-0">
                <i class="bi bi-patch-check"></i>
                <div>{{ $item->type === 'final' ? __('Passed final inspection: this lot is cleared to ship.') : __('Passed. Production can carry on.') }}</div>
            </div>
        @endif
    </div>
</div>
