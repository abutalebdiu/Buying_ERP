{{-- Budget against actual by ledger. Expects $report from App\Support\Budget::report(). --}}
@php
    use App\Support\Export;
    $m = fn ($v) => Export::money($v);
    $tot = $report['totals'];
@endphp
@if (! $report['rows'])
    <div class="text-muted small">@lang('No budget lines and nothing in the books for this scope yet.')</div>
@else
    <div class="table-responsive">
        <table class="table table-sm align-middle small mb-0">
            <thead class="table-light">
            <tr>
                <th>@lang('Ledger')</th>
                <th class="text-end">@lang('Budget to Date')</th>
                <th class="text-end">@lang('Actual to Date')</th>
                <th class="text-end" title="@lang('Expense: budget less actual. Income: actual less budget. Negative is worse than budget.')">@lang('Variance')</th>
                <th style="min-width:9rem">@lang('Used')</th>
                <th class="text-end">@lang('Year Budget')</th>
            </tr>
            </thead>
            <tbody>
            @foreach (['Income', 'Expense'] as $type)
                @php $set = collect($report['rows'])->where('type', $type); @endphp
                @continue($set->isEmpty())
                <tr class="table-light"><td colspan="6" class="fw-semibold">@lang($type)</td></tr>
                @foreach ($set as $r)
                    @php
                        $pct = $r->used;
                        $tone = $type === 'Expense' ? ($pct === null ? 'secondary' : ($pct > 100 ? 'danger' : ($pct > 90 ? 'warning' : 'success'))) : ($pct !== null && $pct >= 100 ? 'success' : 'info');
                    @endphp
                    <tr>
                        <td style="white-space:normal">
                            <span class="fw-semibold">{{ $r->code }}</span> {{ $r->name }}
                            @if ($r->unbudgeted)<span class="badge bg-warning-subtle text-warning-emphasis ms-1">@lang('Not in the budget')</span>@endif
                            @if ($r->over)<span class="badge bg-danger-subtle text-danger-emphasis ms-1">@lang('Over budget')</span>@endif
                        </td>
                        <td class="text-end">{{ $m($r->budget) }}</td>
                        <td class="text-end">{{ $m($r->actual) }}</td>
                        <td class="text-end fw-semibold {{ $r->variance < -0.004 ? 'text-danger' : 'text-success' }}">{{ $m($r->variance) }}</td>
                        <td>
                            @if ($pct === null)
                                <span class="small text-muted">-</span>
                            @else
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:.45rem"><div class="progress-bar bg-{{ $tone }}" style="width: {{ min(100, max(0, $pct)) }}%"></div></div>
                                    <span class="small text-nowrap">{{ rtrim(rtrim(number_format($pct, 1), '0'), '.') }}%</span>
                                </div>
                            @endif
                        </td>
                        <td class="text-end text-muted">{{ $m($r->year) }}</td>
                    </tr>
                @endforeach
                <tr class="fw-semibold">
                    <td>@lang('Total :t', ['t' => __($type)])</td>
                    <td class="text-end">{{ $m($tot[$type]['budget']) }}</td>
                    <td class="text-end">{{ $m($tot[$type]['actual']) }}</td>
                    @php $v = $type === 'Expense' ? $tot[$type]['budget'] - $tot[$type]['actual'] : $tot[$type]['actual'] - $tot[$type]['budget']; @endphp
                    <td class="text-end {{ $v < -0.004 ? 'text-danger' : 'text-success' }}">{{ $m($v) }}</td>
                    <td>{{ $tot[$type]['budget'] > 0.005 ? rtrim(rtrim(number_format($tot[$type]['actual'] / $tot[$type]['budget'] * 100, 1), '0'), '.').'%' : '-' }}</td>
                    <td class="text-end text-muted">{{ $m($tot[$type]['year']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
