{{--
    The quotes on an RFQ side by side: price in its own currency and in BDT, lead time and validity,
    the lowest and the fastest marked, and where the choice stands (comparative statement).
    Expects $item (the RFQ).
--}}
@php
    $quotes = \Illuminate\Support\Facades\DB::table('rfq_quotes as q')
        ->leftJoin('users as f', 'f.id', '=', 'q.factory_id')
        ->leftJoin('currencies as c', 'c.id', '=', 'q.currency_id')
        ->where('q.rfq_id', $item->id)->orderBy('q.base_amount')
        ->get(['q.id', 'q.factory_id', 'f.code', 'f.company_name', 'q.price', 'c.code as cur', 'q.exchange_rate', 'q.base_amount', 'q.lead_days', 'q.valid_until']);
    $today = now()->toDateString();
    $live = $quotes->filter(fn ($q) => ! $q->valid_until || $q->valid_until >= $today);
    $cheapest = $live->sortBy('base_amount')->first()?->id;
    $fastest = $live->whereNotNull('lead_days')->sortBy('lead_days')->first()?->id;
    $grades = \Illuminate\Support\Facades\DB::table('factory_evaluations')->whereIn('factory_id', $quotes->pluck('factory_id'))->whereNull('deleted_at')
        ->orderByDesc('evaluated_on')->get(['factory_id', 'grade', 'valid_until'])->unique('factory_id')->keyBy('factory_id');
    $statement = \App\Models\Sourcing\ComparativeStatement::where('rfq_id', $item->id)->first();
    $orderQty = $item->qty ? (float) $item->qty : 0;
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-bar-chart-steps"></i></span>
            <h6 class="erp-title mb-0">@lang('Quote comparison') <span class="text-muted small">(@lang('lowest price in BDT first'))</span></h6>
        </div>
        @if ($statement)
            <a href="{{ route('admin.comparativestatement.show', $statement->id) }}" class="btn btn-sm {{ $statement->approved_at ? 'btn-outline-success' : 'btn-outline-warning' }}">
                <i class="bi {{ $statement->approved_at ? 'bi-patch-check' : 'bi-hourglass-split' }}"></i>
                {{ $statement->approved_at ? __('Choice approved') : __('Choice waiting for approval') }}
            </a>
        @elseif ($quotes->isNotEmpty() && adminCan('admin.comparativestatement.create'))
            <a href="{{ route('admin.comparativestatement.create', ['rfq_id' => $item->id, 'selected_quote_id' => $cheapest, 'return_to' => '/' . request()->path()]) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-check2-square"></i> @lang('Choose a factory')
            </a>
        @endif
    </div>
    <div class="card-body p-0">
        @if ($quotes->isEmpty())
            <div class="erp-empty py-4 text-center text-muted"><i class="bi bi-inbox"></i> @lang('No quotes yet. Add each factory\'s quote below.')</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>@lang('Factory')</th>
                            <th class="text-end">@lang('Price / pc')</th>
                            <th class="text-end">@lang('In BDT')</th>
                            @if ($orderQty) <th class="text-end">@lang('For :qty pcs (BDT)', ['qty' => \App\Support\Sourcing::qty($orderQty)])</th> @endif
                            <th class="text-end">@lang('Lead Time')</th>
                            <th>@lang('Valid Until')</th>
                            <th>@lang('Grade')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($quotes as $q)
                            @php $expired = $q->valid_until && $q->valid_until < $today; @endphp
                            <tr class="{{ $statement && (int) $statement->selected_quote_id === (int) $q->id ? 'table-success' : '' }} {{ $expired ? 'text-muted' : '' }}">
                                <td>
                                    <span class="fw-semibold">{{ $q->code }}</span> <span class="text-muted small">{{ \Illuminate\Support\Str::limit($q->company_name, 28) }}</span>
                                    @if ($q->id === $cheapest) <span class="badge bg-success-subtle text-success ms-1">@lang('Lowest')</span> @endif
                                    @if ($q->id === $fastest) <span class="badge bg-info-subtle text-info ms-1">@lang('Fastest')</span> @endif
                                    @if ($statement && (int) $statement->selected_quote_id === (int) $q->id) <span class="badge bg-success ms-1"><i class="bi bi-check2"></i> @lang('Chosen')</span> @endif
                                </td>
                                <td class="text-end text-nowrap">{{ $q->cur }} {{ rtrim(rtrim(number_format((float) $q->price, 4), '0'), '.') }}</td>
                                <td class="text-end">{{ number_format((float) $q->base_amount, 2) }}</td>
                                @if ($orderQty) <td class="text-end">{{ number_format((float) $q->base_amount * $orderQty, 0) }}</td> @endif
                                <td class="text-end">{{ $q->lead_days ? $q->lead_days . ' ' . __('days') : '-' }}</td>
                                <td class="text-nowrap">{{ $q->valid_until ? \Carbon\Carbon::parse($q->valid_until)->format('d M Y') : '-' }}
                                    @if ($expired) <span class="badge bg-danger-subtle text-danger">@lang('Expired')</span> @endif</td>
                                <td>
                                    @php $g = $grades[$q->factory_id ?? ''] ?? null; @endphp
                                    @if ($g) <span class="badge bg-{{ ['A' => 'success', 'B' => 'primary', 'C' => 'warning', 'D' => 'danger'][$g->grade ?? ''] ?? 'secondary' }}">{{ $g->grade }}</span>
                                    @else <span class="text-muted small">@lang('Not evaluated')</span> @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
