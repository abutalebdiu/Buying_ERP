{{--
    What an AQL plan means on the floor: for common lot sizes, how many pieces to check and how many
    defects of each severity are accepted (ISO 2859-1, single sampling, normal). Expects $item (the plan).
--}}
@php
    use App\Support\Qc;

    $lots = [50, 150, 280, 500, 1200, 3200, 10000, 35000];
    $levels = config('crud.column_options.aql_plans.inspection_level', []);
@endphp
<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span class="erp-icon erp-icon-sm"><i class="bi bi-table"></i></span>
        <h6 class="erp-title mb-0">@lang('Sampling with this plan')</h6>
        <span class="badge bg-light text-dark">{{ __($levels[$item->inspection_level ?? ''] ?? $item->inspection_level) }}</span>
        <span class="small text-muted">@lang('ISO 2859-1 · single sampling · normal inspection')</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>@lang('Lot up to (pcs)')</th><th>@lang('Code')</th><th class="text-end">@lang('Check (pcs)')</th>
                        <th class="text-end">@lang('Critical') <span class="text-muted fw-normal">({{ Qc::aqlLabel($item->aql_critical) }})</span></th>
                        <th class="text-end">@lang('Major') <span class="text-muted fw-normal">({{ Qc::aqlLabel($item->aql_major) }})</span></th>
                        <th class="text-end">@lang('Minor') <span class="text-muted fw-normal">({{ Qc::aqlLabel($item->aql_minor) }})</span></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($lots as $lot)
                    @php($p = Qc::plan($lot, $item))
                    <tr>
                        <td class="fw-semibold">{{ number_format($lot) }}</td>
                        <td>{{ $p['letter'] }}</td>
                        <td class="text-end">{{ number_format($p['sample']) }}</td>
                        @foreach (['critical', 'major', 'minor'] as $s)
                            <td class="text-end">@lang('accept') <b>{{ $p[$s]['ac'] }}</b> · @lang('reject') {{ $p[$s]['re'] }}</td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> @lang('An inspection with this plan works these numbers out from its own lot size; the table is a guide for the floor.')</div>
    </div>
</div>
