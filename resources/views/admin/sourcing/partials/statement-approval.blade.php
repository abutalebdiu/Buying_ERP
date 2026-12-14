{{--
    A comparative statement's decision: the chosen quote against the lowest one, who approved it
    (never the person who wrote it), and the step after: a draft factory PO from the chosen quote.
    Expects $item (the comparative statement).
--}}
@php
    $chosen = \Illuminate\Support\Facades\DB::table('rfq_quotes as q')->leftJoin('users as f', 'f.id', '=', 'q.factory_id')
        ->leftJoin('currencies as c', 'c.id', '=', 'q.currency_id')->where('q.id', $item->selected_quote_id)
        ->first(['q.id', 'f.code', 'f.company_name', 'q.price', 'c.code as cur', 'q.base_amount', 'q.lead_days', 'q.valid_until']);
    // Expired quotes are left out: a price nobody stands by is no yardstick.
    $valid = \Illuminate\Support\Facades\DB::table('rfq_quotes')->where('rfq_id', $item->rfq_id)
        ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()->toDateString()));
    $lowest = (clone $valid)->min('base_amount');
    $count = (clone $valid)->count();
    $rfq = \App\Models\Sourcing\Rfq::find($item->rfq_id);
    $isMaker = (int) $item->entry_id === (int) auth('admin')->id();
    $approver = $item->approved_by ? \Illuminate\Support\Facades\DB::table('admins')->where('id', $item->approved_by)->value('name') : null;
    $po = \App\Models\Sourcing\FactoryPo::where('rfq_quote_id', $item->selected_quote_id)->where('stage', '!=', 'cancelled')->first();
    $above = $chosen && $lowest > 0 ? ((float) $chosen->base_amount - (float) $lowest) / (float) $lowest * 100 : 0;
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-patch-check"></i></span>
            <h6 class="erp-title mb-0">@lang('Decision')</h6>
            @if ($item->approved_at)
                <span class="badge bg-success">@lang('Approved')</span>
            @else
                <span class="badge bg-warning text-dark">@lang('Waiting for approval')</span>
            @endif
        </div>
        <div class="d-flex gap-2">
            @if (! $item->approved_at && adminCan('admin.sourcing.approvestatement'))
                @if ($isMaker)
                    <span class="btn btn-sm btn-outline-secondary disabled"><i class="bi bi-person-lock"></i> @lang('Needs another approver')</span>
                @else
                    <form method="POST" action="{{ route('admin.sourcing.approvestatement', $item->id) }}">@csrf
                        <button class="btn btn-sm btn-success"><i class="bi bi-check2-circle"></i> @lang('Approve')</button>
                    </form>
                @endif
            @endif
            @if ($item->approved_at && $po)
                <a href="{{ route('admin.factorypo.show', $po->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-text"></i> {{ $po->code }}</a>
            @elseif ($item->approved_at && $rfq?->order_id && adminCan('admin.sourcing.makepo'))
                <form method="POST" action="{{ route('admin.sourcing.makepo', $item->id) }}">@csrf
                    <button class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-plus"></i> @lang('Make factory PO')</button>
                </form>
            @endif
        </div>
    </div>
    <div class="card-body">
        <dl class="row erp-detail mb-0">
            <div class="col-12 col-md-4"><dt>@lang('Chosen factory')</dt><dd>{{ $chosen ? trim($chosen->code . ' - ' . $chosen->company_name) : '-' }}</dd></div>
            <div class="col-6 col-md-4"><dt>@lang('Price / pc')</dt><dd>{{ $chosen ? $chosen->cur . ' ' . rtrim(rtrim(number_format((float) $chosen->price, 4), '0'), '.') : '-' }}
                <small class="text-muted">(BDT {{ number_format((float) ($chosen->base_amount ?? 0), 2) }})</small></dd></div>
            <div class="col-6 col-md-4"><dt>@lang('Against the lowest of :n valid quotes', ['n' => $count])</dt><dd>
                @if ($above > 0.005) <span class="text-warning fw-semibold">+{{ number_format($above, 1) }}%</span> <small class="text-muted">@lang('so the reason matters')</small>
                @else <span class="text-success fw-semibold">@lang('Lowest price')</span> @endif
            </dd></div>
            <div class="col-12 col-md-8"><dt>@lang('Why this factory')</dt><dd>{{ $item->reason }}</dd></div>
            <div class="col-12 col-md-4"><dt>@lang('Approved')</dt><dd>
                @if ($item->approved_at) {{ \Carbon\Carbon::parse($item->approved_at)->format('d M Y h:i A') }} @lang('by') {{ $approver ?: '-' }}
                @else <span class="text-muted">@lang('Someone other than the person who wrote it approves it.')</span> @endif
            </dd></div>
        </dl>
        @if ($item->approved_at && ! $rfq?->order_id)
            <div class="alert alert-info small mb-0 mt-2"><i class="bi bi-info-circle"></i> @lang('This RFQ is not linked to an order yet. Link it to the confirmed order to make the factory PO from here.')</div>
        @endif
    </div>
</div>
