{{--
    A GRN's state (design 7.8): what it received and what that is worth, against which purchase or
    material booking, how much of each purchase line is now in, and the Post / Cancel steps.
    Expects $item (the GRN).
--}}
@php
    use App\Support\Inventory;
    use Illuminate\Support\Facades\DB;

    $stage = $item->stage ?: 'draft';
    $lines = DB::table('grn_lines')->where('grn_id', $item->id)->get();
    $value = Inventory::grnValue($item->id);
    $poster = $item->posted_by ? DB::table('admins')->where('id', $item->posted_by)->value('name') : null;
    $purchase = $item->purchase_id ? DB::table('purchses')->where('id', $item->purchase_id)->first(['id', 'pid', 'totalamount', 'exchange_rate']) : null;
    $booking = $item->material_booking_id ? DB::table('material_bookings')->where('id', $item->material_booking_id)->first(['id', 'code', 'qty', 'product_id']) : null;
    $progress = $purchase
        ? DB::table('purchase_details')->whereNull('purchase_details.deleted_at')->where('purchase_id', $purchase->id)
            ->leftJoin('products', 'products.id', '=', 'purchase_details.product_id')
            ->get(['purchase_details.id', 'products.name', 'purchase_details.qty'])
            ->map(fn ($d) => (object) ['name' => $d->name, 'ordered' => (float) $d->qty, 'received' => Inventory::received('purchase_detail_id', $d->id)])
        : ($booking ? collect([(object) ['name' => DB::table('products')->where('id', $booking->product_id)->value('name'), 'ordered' => (float) $booking->qty, 'received' => Inventory::received('material_booking_id', $booking->id)]]) : collect());
    $match = DB::table('invoice_matches')->whereNull('deleted_at')->where('grn_id', $item->id)->first();
    $stageColor = Inventory::STAGE_COLORS[$stage];
    $cards = [
        ['Stage', $item->stage_label, $stage === 'draft' ? __('Add lines, then post') : (($item->posted_at ? \Carbon\Carbon::parse($item->posted_at)->format('d M Y') : '') . ($poster ? ' · ' . $poster : '')), $stage === 'posted' ? 'bi-box-arrow-in-down' : ($stage === 'cancelled' ? 'bi-x-octagon' : 'bi-pencil-square'), $stageColor],
        ['Lines', number_format($lines->count()), __(':q units in all', ['q' => Inventory::qty($lines->sum('qty'))]), 'bi-list-check', 'primary'],
        ['Value (BDT)', number_format($value, 2), __('Qty x unit cost'), 'bi-cash-stack', 'primary'],
        ['Against', $purchase ? ($purchase->pid ?: __('Purchase') . ' #' . $purchase->id) : ($booking ? $booking->code : __('Direct receipt')), $purchase ? __('Purchase') : ($booking ? __('Material booking') : __('No purchase or booking')), 'bi-link-45deg', 'secondary'],
    ];
@endphp

@include('admin.inventory.partials.cards')

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-box-arrow-in-down"></i></span>
            <h6 class="erp-title mb-0">@lang('Receiving')</h6>
            {!! Inventory::stageBadge($stage) !!}
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (adminCan('admin.inventory.warehouse'))
                <a href="{{ route('admin.inventory.warehouse', $item->warehouse_id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-building"></i> {{ $item->warehouse?->name }}</a>
            @endif
            @if ($stage === 'draft' && $lines->isNotEmpty() && adminCan('admin.inventory.postgrn'))
                <form method="POST" action="{{ route('admin.inventory.postgrn', $item->id) }}"
                      onsubmit="return confirm('{{ __('Post this GRN? The goods go into stock and the GRN is then fixed.') }}')">@csrf
                    <button class="btn btn-sm btn-primary"><i class="bi bi-box-arrow-in-down"></i> @lang('Post to Stock')</button>
                </form>
            @endif
            @if ($stage === 'posted' && adminCan('admin.inventory.cancelgrn'))
                <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#grnCancel"><i class="bi bi-x-circle"></i> @lang('Cancel GRN')</button>
            @endif
        </div>
    </div>
    <div class="card-body">
        @if ($stage === 'posted' && adminCan('admin.inventory.cancelgrn'))
            <form method="POST" action="{{ route('admin.inventory.cancelgrn', $item->id) }}" class="collapse mb-3 {{ $errors->has('cancel_reason') ? 'show' : '' }}" id="grnCancel">@csrf
                <label class="form-label">@lang('Why is this GRN cancelled?') <span class="text-danger">*</span></label>
                <textarea name="cancel_reason" class="form-control @error('cancel_reason') is-invalid @enderror" rows="2" minlength="10" maxlength="500" required>{{ old('cancel_reason') }}</textarea>
                @error('cancel_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="small text-muted mt-1">@lang('The goods go out of stock again. Not possible once they have moved on, are reserved, or the GRN is matched to a bill.')</div>
                <button class="btn btn-sm btn-danger mt-2">@lang('Cancel GRN')</button>
            </form>
        @endif

        @if ($progress->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>{{ $purchase ? __('Purchase line') : __('Material booked') }}</th><th class="text-end">{{ $purchase ? __('Bought') : __('Booked') }}</th><th class="text-end">@lang('Received')</th><th class="text-end">@lang('Still to come')</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($progress as $p)
                        @php($left = max(0, $p->ordered - $p->received))
                        <tr>
                            <td>{{ $p->name }}</td>
                            <td class="text-end">{{ Inventory::qty($p->ordered) }}</td>
                            <td class="text-end">{{ Inventory::qty($p->received) }}</td>
                            <td class="text-end fw-semibold">{{ Inventory::qty($left) }}</td>
                            <td>@if ($left < 0.0005)<span class="badge bg-success">@lang('All received')</span>@elseif ($p->received > 0)<span class="badge bg-warning text-dark">@lang('Part received')</span>@else<span class="badge bg-secondary">@lang('Not yet')</span>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> @lang('Received counts every GRN that is not cancelled, drafts included.')</div>
        @else
            <div class="text-muted small"><i class="bi bi-info-circle"></i> @lang('Not against a purchase or booking (for example buyer-supplied goods or samples). Add each item received below.')</div>
        @endif

        @if ($stage === 'cancelled')
            <div class="alert alert-danger mt-3 mb-0"><i class="bi bi-x-octagon"></i> @lang('Cancelled'): {{ $item->cancel_reason }}</div>
        @elseif ($stage === 'posted' && $purchase)
            @if ($match)
                @php($ok = abs((float) $match->difference) <= Inventory::matchTolerance())
                <div class="alert alert-{{ $ok ? 'success' : 'warning' }} mt-3 mb-0">
                    <i class="bi {{ $ok ? 'bi-check2-circle' : 'bi-exclamation-triangle' }}"></i>
                    {{ $ok ? __('Supplier bill :no matches this GRN.', ['no' => $match->bill_no]) : __('Supplier bill :no differs from this GRN by :d BDT. Check prices or quantities before paying.', ['no' => $match->bill_no, 'd' => number_format((float) $match->difference, 2)]) }}
                </div>
            @else
                <div class="alert alert-info mt-3 mb-0"><i class="bi bi-receipt"></i> @lang('When the supplier\'s bill comes, match it below (purchase, GRN and bill) before it is paid.')</div>
            @endif
        @endif
    </div>
</div>
