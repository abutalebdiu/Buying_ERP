{{--
    How the FOB price came about: the lines' cost per piece, the factory price, the commission
    (from the sheet, or the buyer's agreement), the final price against the buyer's target,
    and the frozen revisions. Expects $item (the cost sheet).
--}}
@php
    use App\Support\Commission;

    $sheetLines = \App\Models\Costing\CostSheetItem::with('costHead')->where('cost_sheet_id', $item->id)->get();
    $cur = optional($item->currency)->code;
    $money = fn ($v, $d = 4) => number_format((float) $v, $d);
    $linesTotal = (float) $sheetLines->sum('amount');
    $byGroup = $sheetLines->groupBy(fn ($l) => optional($l->costHead)->group ?: 'other')->map->sum('amount');
    $isCommission = $item->business_model === 'commission';
    $perPiece = $isCommission ? Commission::perPiece($item->commission_basis, $item->commission_rate, $item->final_price, $item->qty) : 0;
    $pct = $isCommission ? Commission::percentOfPrice($item->commission_basis, $item->commission_rate, $item->final_price, $item->qty) : 0;
    $limit = Commission::warnAbovePct();
    $terms = $isCommission ? Commission::resolve($item->buyer_id, $item->style_id, $item->qty) : null;
    $fromAgreement = $terms && $terms['basis'] === $item->commission_basis && (float) $terms['rate'] === (float) $item->commission_rate;
    $gap = (float) $item->final_price - (float) $item->target_price;
    $revisions = \App\Models\Costing\CostSheetRevision::where('cost_sheet_id', $item->id)->orderByDesc('revision')->get();
@endphp

<div class="row g-3 mt-0">
    <div class="col-12 col-xl-7">
        <div class="card h-100 mt-3">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="erp-icon erp-icon-sm"><i class="bi bi-calculator"></i></span>
                <h6 class="erp-title mb-0">@lang('Price build-up') <span class="text-muted small">({{ $cur }} @lang('per piece'))</span></h6>
            </div>
            <div class="card-body">
                @if ($isCommission && $pct > $limit)
                    <div class="alert alert-warning py-2 small">
                        <i class="bi bi-exclamation-triangle"></i>
                        @lang('Commission is :pct% of the FOB price, above the :limit% that Bangladesh Bank allows without approval for foreign agent commission.', ['pct' => number_format($pct, 2), 'limit' => rtrim(rtrim(number_format($limit, 2), '0'), '.')])
                    </div>
                @endif
                <table class="table table-sm mb-0 erp-buildup">
                    <tbody>
                    @foreach ($byGroup as $group => $sum)
                        <tr><td class="text-muted">{{ __(['fabric' => 'Fabric', 'trims' => 'Trims & accessories', 'cm' => 'CM (cutting & making)', 'wash' => 'Washing', 'test' => 'Testing', 'freight' => 'Freight', 'other' => 'Other'][$group] ?? \Illuminate\Support\Str::headline($group)) }}</td><td class="text-end">{{ $money($sum) }}</td></tr>
                    @endforeach
                    <tr class="fw-semibold"><td>@lang('Cost from lines')</td><td class="text-end">{{ $money($linesTotal) }}</td></tr>
                    <tr><td>@lang('Factory price')</td><td class="text-end">{{ $money($item->factory_price) }}</td></tr>
                    @if ($isCommission)
                        <tr>
                            <td>@lang('Commission')
                                <span class="text-muted small">({{ __(Commission::BASES[$item->commission_basis ?? ''] ?? '-') }}, {{ rtrim(rtrim(number_format((float) $item->commission_rate, 4), '0'), '.') }}{{ $item->commission_basis === 'percent' ? '%' : ' ' . $cur }})</span>
                            </td>
                            <td class="text-end">{{ $money($perPiece) }} <span class="text-muted small">({{ number_format($pct, 2) }}%)</span></td>
                        </tr>
                    @else
                        <tr><td>@lang('Margin over factory price')</td><td class="text-end">{{ $money((float) $item->final_price - (float) $item->factory_price) }}</td></tr>
                    @endif
                    <tr class="fw-bold border-top"><td>@lang('Final FOB price')</td><td class="text-end">{{ $money($item->final_price) }}</td></tr>
                    <tr><td>@lang('Buyer target price')</td><td class="text-end">{{ $money($item->target_price) }}</td></tr>
                    <tr>
                        <td>@lang('Against target')</td>
                        <td class="text-end {{ $gap > 0 ? 'text-danger' : 'text-success' }}">{{ $gap > 0 ? '+' : '' }}{{ $money($gap) }}</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-5">
        <div class="card h-100 mt-3">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="erp-icon erp-icon-sm"><i class="bi bi-cash-stack"></i></span>
                <h6 class="erp-title mb-0">@lang('Order value')</h6>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-6"><dt>@lang('FOB value') ({{ $cur }})</dt><dd>{{ $money((float) $item->final_price * (float) $item->qty, 2) }}</dd></div>
                    <div class="col-6"><dt>@lang('In BDT')</dt><dd>{{ $money($item->base_amount, 2) }}</dd></div>
                    @if ($isCommission)
                        <div class="col-6"><dt>@lang('Commission on order') ({{ $cur }})</dt><dd>{{ $money($perPiece * (float) $item->qty, 2) }}</dd></div>
                        <div class="col-6"><dt>@lang('Commission terms')</dt>
                            <dd class="small">
                                @if ($fromAgreement)
                                    @lang('From agreement') <a href="{{ route('admin.commissionagreement.show', $terms['agreement']->id) }}">{{ $terms['agreement']->code }}</a>@if ($terms['rule']), @lang('rule for') {{ $terms['rule']->scope === 'style' ? __('this style') : ($terms['rule']->scope === 'product_category' ? __('this category') : __('the whole agreement')) }}@endif
                                @else
                                    @lang('Set on this sheet.')@if ($terms) @lang('The agreement would give') {{ __(Commission::BASES[$terms['basis'] ?? ''] ?? '') }} {{ rtrim(rtrim(number_format((float) $terms['rate'], 4), '0'), '.') }}@endif
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-clock-history"></i></span>
            <h6 class="erp-title mb-0">@lang('Revisions') <span class="badge bg-light text-dark ms-1">{{ $revisions->count() }}</span>
                <span class="text-muted small ms-2">@lang('Now at revision') {{ (int) $item->revision }}</span></h6>
        </div>
        @if (adminCan('admin.costsheet.revise'))
            <form method="POST" action="{{ route('admin.costsheet.revise', $item->id) }}" class="d-flex gap-2 align-items-start">
                @csrf
                <div>
                    <input type="text" name="reason" maxlength="191" required class="form-control form-control-sm {{ $errors->has('reason') ? 'is-invalid' : '' }}"
                           placeholder="@lang('Why: e.g. buyer asked for a lower price')" value="{{ old('reason') }}" style="min-width:280px">
                    @error('reason')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-camera"></i> @lang('Save as revision')</button>
            </form>
        @endif
    </div>
    <div class="card-body p-0">
        @if ($revisions->isEmpty())
            <div class="erp-empty py-4 text-center text-muted"><i class="bi bi-inbox"></i> @lang('No earlier revision yet. Save one before you change the price for the buyer.')</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>@lang('Revision')</th><th>@lang('Reason')</th><th class="text-end">@lang('Final FOB')</th><th>@lang('Saved')</th><th class="text-end">@lang('Action')</th></tr></thead>
                    <tbody>
                    @foreach ($revisions as $rev)
                        <tr>
                            <td>{{ $rev->revision }}</td>
                            <td>{{ $rev->reason }}</td>
                            <td class="text-end">{{ $money($rev->snapshot['sheet']['final_price'] ?? 0) }}</td>
                            <td>{{ optional($rev->created_at)->format('d M Y h:i A') }}</td>
                            <td class="text-end">
                                @if (adminCan('admin.costsheetrevision.show'))
                                    <a href="{{ route('admin.costsheetrevision.show', $rev->id) }}" class="btn btn-sm btn-outline-secondary" title="@lang('View')"><i class="bi bi-eye"></i></a>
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
