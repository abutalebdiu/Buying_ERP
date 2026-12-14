{{-- On an asset's page: who holds it now (take it back), handover history and repairs. Expects $asset. --}}
@pushOnce('style-lib', 'erp-crud-css')
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}">
@endPushOnce
@php
    use App\Support\Hr;
    use Illuminate\Support\Facades\DB;
    $status = Hr::assetStatus($asset->id);
    $history = DB::table('asset_custodies as c')->join('employees as e', 'e.id', '=', 'c.employee_id')->whereNull('c.deleted_at')
        ->where('c.asset_id', $asset->id)->orderByDesc('c.given_on')->orderByDesc('c.id')->limit(20)
        ->get(['c.*', 'e.name', 'e.emp_id']);
    $repairs = DB::table('asset_maintenances as m')->leftJoin('users as u', 'u.id', '=', 'm.vendor_id')->whereNull('m.deleted_at')
        ->where('m.asset_id', $asset->id)->orderByDesc('m.serviced_on')->limit(10)->get(['m.*', 'u.name as vendor']);
    $free = max(0, (int) $asset->qty - $status['out']);
    $d = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d M Y') : '-';
    $cards = [
        ['With People', $status['out'] . ' / ' . (int) $asset->qty, $status['holders']->pluck('name')->unique()->implode(', ') ?: __('No one holds it now'), 'bi-people', $status['out'] ? 'primary' : 'secondary'],
        ['In Store', $free, $asset->location ?: __('No location entered'), 'bi-archive', $free ? 'success' : 'warning'],
        ['Repairs and Services', $repairs->count(), __('Cost BDT :c', ['c' => number_format((float) $repairs->sum('cost'), 2)]), 'bi-tools', 'info'],
        ['Next Service', $status['last_service']?->next_due_on ? $d($status['last_service']->next_due_on) : '-', $status['last_service'] ? __('Last :d', ['d' => $d($status['last_service']->serviced_on)]) : __('No service recorded'), 'bi-calendar-check', $status['last_service']?->next_due_on && $status['last_service']->next_due_on < now()->toDateString() ? 'danger' : 'secondary'],
    ];
@endphp
<div class="erp-crud erp-style-{{ config('crud.style', 'a') }} mt-3">
    @include('admin.commercial.partials.cards')

    <div class="card mt-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3">
                <span class="erp-icon"><i class="bi bi-arrow-left-right"></i></span>
                <div>
                    <h5 class="erp-title">@lang('Handovers')</h5>
                    <div class="erp-sub">@lang('Who had this asset, when, and how it came back.')</div>
                </div>
            </div>
            <div class="d-flex gap-2">
                @if ($free > 0 && ! $asset->disposed_at && adminCan('admin.assetcustody.create'))
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.assetcustody.create', ['asset_id' => $asset->id, 'location' => $asset->location]) }}"><i class="bi bi-box-arrow-right"></i> @lang('Give to Someone')</a>
                @endif
                @if (adminCan('admin.assetmaintenance.create'))
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.assetmaintenance.create', ['asset_id' => $asset->id]) }}"><i class="bi bi-tools"></i> @lang('Record Repair')</a>
                @endif
            </div>
        </div>
        <div class="card-body">
            @if ($history->isEmpty())
                <p class="text-muted mb-0">@lang('Never given to anyone.')</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="table-light"><tr><th>@lang('Person')</th><th class="text-center">@lang('Qty')</th><th>@lang('Given')</th><th>@lang('Returned')</th><th>@lang('Condition')</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($history as $h)
                            <tr>
                                <td class="text-start"><a href="{{ route('admin.employee.show', $h->employee_id) }}">{{ $h->name }}</a> <span class="text-muted">{{ $h->emp_id }}</span></td>
                                <td class="text-center">{{ $h->qty }}</td>
                                <td class="text-nowrap text-start">{{ $d($h->given_on) }}</td>
                                <td class="text-nowrap text-start">{!! $h->returned_on ? e($d($h->returned_on)) : '<span class="badge bg-primary">' . e(__('Still held')) . '</span>' !!}</td>
                                <td class="text-start">{{ Hr::label(Hr::CONDITIONS, $h->condition_out) }}{{ $h->condition_in ? ' → ' . Hr::label(Hr::RETURN_CONDITIONS, $h->condition_in) : '' }}</td>
                                <td class="text-end"><a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.assetcustody.show', $h->id) }}"><i class="bi bi-eye"></i></a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($status['out'] && adminCan('admin.hrdesk.custody'))
                    <div class="small mt-2"><a href="{{ route('admin.hrdesk.custody', ['search' => $asset->code ?: $asset->title]) }}">@lang('Take it back from the Who Holds Which Asset report')</a></div>
                @endif
            @endif
        </div>
    </div>

    @if ($repairs->isNotEmpty())
        <div class="card mt-3">
            <div class="card-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-tools"></i></span>
                    <div><h5 class="erp-title">@lang('Repairs and Services')</h5><div class="erp-sub">@lang('The latest 10.')</div></div>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light"><tr><th>@lang('Date')</th><th>@lang('Type')</th><th>@lang('Work Done')</th><th>@lang('By')</th><th class="text-end">@lang('Cost (BDT)')</th><th>@lang('Next Due')</th></tr></thead>
                    <tbody>
                    @foreach ($repairs as $m)
                        <tr>
                            <td class="text-nowrap text-start"><a href="{{ route('admin.assetmaintenance.show', $m->id) }}">{{ $d($m->serviced_on) }}</a></td>
                            <td class="text-start">{{ Hr::label(Hr::MAINTENANCE_TYPES, $m->type) }}</td>
                            <td class="text-start">{{ \Illuminate\Support\Str::limit($m->work_done, 60) }}</td>
                            <td class="text-start">{{ $m->vendor ?: '-' }}</td>
                            <td class="text-end">{{ number_format((float) $m->cost, 2) }}</td>
                            <td class="text-nowrap text-start">{{ $d($m->next_due_on) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
