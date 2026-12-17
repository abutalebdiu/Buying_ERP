@extends('admin.layouts.app', ['title' => 'Price Offer'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        [$label, $tone] = $state;
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
        $rate = fn ($v) => rtrim(rtrim(number_format((float) $v, 4), '0'), '.');
        $agency = ($offer->business_model ?: 'agency') === 'agency';
        $bases = \App\Support\Commission::BASES;
        $total = $lines->sum(fn ($l) => round((float) $l->qty * (float) $l->price, 2));
        $factoryTotal = $lines->sum(fn ($l) => round((float) $l->qty * (float) $l->factory_price, 2));
        $hasFactory = $lines->contains(fn ($l) => (float) $l->factory_price > 0);
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-tags"></i></span>
                    <div>
                        <h5 class="erp-title">{{ $offer->qid ?: __('Price Offer') . ' #' . $offer->id }}
                            <span class="badge bg-{{ $tone }} ms-1">{{ __($label) }}</span>
                            @if ($offer->revision)<span class="badge bg-light text-dark border ms-1">@lang('Revision') {{ $offer->revision }}</span>@endif
                        </h5>
                        <div class="erp-sub">{{ collect([$offer->customer?->code, $offer->customer?->company_name ?: $offer->customer?->name])->filter()->implode(' - ') }}
                            @if ($offer->business_model) · {{ __(\App\Support\OrderMerch::MODELS[$offer->business_model ?? ''] ?? $offer->business_model) }} @endif</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.quotation.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> @lang('Price Offers')</a>
                    @if (adminCan('admin.quotation.invoice.print'))
                        <a href="{{ route('admin.quotation.invoice.print', $offer->id) }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> @lang('Print')</a>
                    @endif
                    @if ($editable && adminCan('admin.quotation.edit'))
                        <a href="{{ route('admin.quotation.edit', $offer->id) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if ($offer->approval_status === 'Pending' && $offer->status === 'Active' && adminCan('admin.quotation.approve'))
                        <form method="POST" action="{{ route('admin.quotation.approve', $offer->id) }}" class="d-inline" onsubmit="return confirm('{{ __('Approve this price offer? It is then locked; a change needs a new revision.') }}')">
                            @csrf<button class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> @lang('Approve')</button>
                        </form>
                    @endif
                    @if ($offer->approval_status === 'Pending' && $offer->status === 'Active' && adminCan('admin.quotation.reject'))
                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="collapse" data-bs-target="#rejectBox"><i class="bi bi-arrow-return-left"></i> @lang('Send Back')</button>
                    @endif
                    @if ($live && adminCan('admin.ordermerch.create'))
                        <a href="{{ route('admin.ordermerch.create', ['quotation_id' => $offer->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-bag-plus"></i> @lang('Make Order')</a>
                    @endif
                    @if ($live && adminCan('admin.quotation.revise'))
                        <form method="POST" action="{{ route('admin.quotation.revise', $offer->id) }}" class="d-inline" onsubmit="return confirm('{{ __('Make a new revision of this offer? This one will show as Replaced.') }}')">
                            @csrf<button class="btn btn-outline-primary btn-sm"><i class="bi bi-files"></i> @lang('New Revision')</button>
                        </form>
                    @endif
                    @if ($live && adminCan('admin.quotation.outcome'))
                        @if ($offer->outcome === 'Lost')
                            <form method="POST" action="{{ route('admin.quotation.outcome', $offer->id) }}" class="d-inline">
                                @csrf<input type="hidden" name="outcome" value="Open"><button class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i> @lang('Open Again')</button>
                            </form>
                        @else
                            <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="collapse" data-bs-target="#lostBox"><i class="bi bi-x-circle"></i> @lang('Mark Lost')</button>
                        @endif
                    @endif
                    @if ($editable && adminCan('admin.quotation.destroy'))
                        <button type="button" class="btn btn-outline-danger btn-sm confirmationBtn" data-question="@lang('Delete this price offer?')"
                                data-action="{{ route('admin.quotation.destroy', $offer->id) }}"><i class="bi bi-trash"></i> @lang('Delete')</button>
                    @endif
                </div>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <div class="collapse {{ $errors->has('reject_reason') ? 'show' : '' }}" id="rejectBox">
                    <form method="POST" action="{{ route('admin.quotation.reject', $offer->id) }}" class="alert alert-light border d-flex flex-wrap gap-2 align-items-end">
                        @csrf
                        <div class="flex-grow-1"><label class="form-label">@lang('Why is it sent back?') <span class="text-danger">*</span></label>
                            <input type="text" name="reject_reason" maxlength="255" class="form-control form-control-sm" required></div>
                        <button class="btn btn-danger btn-sm">@lang('Send Back')</button>
                    </form>
                </div>
                <div class="collapse {{ $errors->has('outcome_note') ? 'show' : '' }}" id="lostBox">
                    <form method="POST" action="{{ route('admin.quotation.outcome', $offer->id) }}" class="alert alert-light border d-flex flex-wrap gap-2 align-items-end">
                        @csrf<input type="hidden" name="outcome" value="Lost">
                        <div class="flex-grow-1"><label class="form-label">@lang('Why did the buyer not take it?') <span class="text-danger">*</span></label>
                            <input type="text" name="outcome_note" maxlength="191" class="form-control form-control-sm" placeholder="@lang('Price, delivery time, went to another supplier ...')" required></div>
                        <button class="btn btn-dark btn-sm">@lang('Mark Lost')</button>
                    </form>
                </div>

                @if ($offer->approval_status === 'Rejected' && $offer->media)
                    <div class="alert alert-warning py-2"><i class="bi bi-arrow-return-left"></i> {{ $offer->media }}</div>
                @endif
                @if ($offer->outcome === 'Lost')
                    <div class="alert alert-secondary py-2"><i class="bi bi-x-circle"></i> @lang('Lost'): {{ $offer->outcome_note }}</div>
                @endif
                @if ($isOld)
                    <div class="alert alert-info py-2"><i class="bi bi-info-circle"></i> @lang('An older quotation, made before price offers. It is kept to look at.')</div>
                @endif

                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-2"><div class="text-muted small">@lang('Offer Date')</div><div class="fw-semibold">{{ $offer->date ? showDateTime($offer->date, 'd M Y') : '-' }}</div></div>
                    <div class="col-6 col-md-2"><div class="text-muted small">@lang('Valid Until')</div><div class="fw-semibold">{{ $offer->valid_until ? showDateTime($offer->valid_until, 'd M Y') : '-' }}</div></div>
                    <div class="col-6 col-md-2"><div class="text-muted small">@lang('Currency')</div><div class="fw-semibold">{{ $currency }} @if ($offer->currency_id && (float) $offer->exchange_rate != 1)<span class="text-muted small">@ {{ $rate($offer->exchange_rate) }}</span>@endif</div></div>
                    <div class="col-6 col-md-2"><div class="text-muted small">@lang('Incoterm') · @lang('Payment')</div><div class="fw-semibold">{{ $incoterm ?: '-' }} · {{ $term ?: '-' }}</div></div>
                    <div class="col-6 col-md-2"><div class="text-muted small">@lang('Inquiry')</div><div class="fw-semibold">
                        @if ($inquiry)<a href="{{ route('admin.inquiry.show', $inquiry->id) }}">{{ $inquiry->code }}</a>@else - @endif</div></div>
                    <div class="col-6 col-md-2"><div class="text-muted small">@lang('Cost Sheet')</div><div class="fw-semibold">
                        @if ($costSheet)<a href="{{ route('admin.costsheet.show', $costSheet->id) }}">{{ $costSheet->code }}</a>@else - @endif</div></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light"><tr>
                            <th>#</th><th>@lang('Style')</th><th>@lang('Product')</th><th>@lang('Unit')</th><th class="text-end">@lang('Qty')</th>
                            <th class="text-end">@lang('Offer Price')</th><th class="text-end">@lang('Value')</th>
                            @if ($hasFactory)<th class="text-end">@lang('Factory Price')</th><th class="text-end">@lang('Margin')</th>@endif
                            @if ($agency)<th>@lang('Commission')</th>@endif
                            <th>@lang('Note')</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($lines as $i => $l)
                            @php $value = round((float) $l->qty * (float) $l->price, 2); @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td><td>{{ $l->style_no ?: '-' }}</td><td>{{ collect([$l->product_code, $l->product])->filter()->implode(' - ') }}</td><td>{{ $l->uom }}</td>
                                <td class="text-end">{{ $qty($l->qty) }}</td><td class="text-end">{{ $rate($l->price) }}</td><td class="text-end">{{ number_format($value, 2) }}</td>
                                @if ($hasFactory)
                                    <td class="text-end">{{ (float) $l->factory_price ? $rate($l->factory_price) : '-' }}</td>
                                    <td class="text-end">{{ (float) $l->factory_price ? number_format($value - round((float) $l->qty * (float) $l->factory_price, 2), 2) : '-' }}</td>
                                @endif
                                @if ($agency)<td>{{ $l->commission_basis ? __($bases[$l->commission_basis ?? ''] ?? $l->commission_basis) . ' ' . $rate($l->commission_rate) : '-' }}</td>@endif
                                <td>{{ $l->note }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr class="fw-semibold"><td colspan="4" class="text-end">@lang('Total')</td><td class="text-end">{{ $qty($lines->sum('qty')) }}</td><td></td>
                            <td class="text-end text-nowrap">{{ $currency }} {{ number_format($total, 2) }}</td>
                            @if ($hasFactory)<td></td><td class="text-end">{{ number_format($total - $factoryTotal, 2) }}</td>@endif
                            @if ($agency)<td></td>@endif<td></td></tr></tfoot>
                    </table>
                </div>
                @if ($offer->currency_id && (float) $offer->exchange_rate != 1)
                    <div class="small text-muted mb-3">@lang('In taka'): {{ number_format((float) $offer->base_total, 2) }}</div>
                @endif
                @if ($offer->note)
                    <div class="mb-3"><div class="text-muted small">@lang('Note for the buyer')</div><div style="white-space:pre-line">{{ $offer->note }}</div></div>
                @endif

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <h6 class="erp-section">@lang('Orders from this offer')</h6>
                        @forelse ($orders as $o)
                            <div><a href="{{ route('admin.ordermerch.show', $o->id) }}">{{ $o->oid ?: '#' . $o->id }}</a> · {{ __($o->order_status ?: 'Draft') }}</div>
                        @empty
                            <div class="text-muted small">@lang('No order yet. When the buyer accepts, use Make Order.')</div>
                        @endforelse
                    </div>
                    <div class="col-12 col-md-6">
                        <h6 class="erp-section">@lang('Record')</h6>
                        <div class="small">@lang('Made by') {{ $offer->entryuser?->name ?: $offer->employee?->name ?: '-' }} · {{ $offer->created_at?->format('d M Y h:i A') }}</div>
                        @if ($offer->approved_at)
                            <div class="small">{{ $offer->approval_status === 'Rejected' ? __('Sent back by') : __('Approved by') }} {{ $offer->approvedby?->name ?: '-' }} · {{ showDateTime($offer->approved_at, 'd M Y h:i A') }}</div>
                        @endif
                        @if ($chain->isNotEmpty())
                            <div class="small mt-2">@lang('Revisions'):
                                @foreach ($chain as $c)
                                    @if ($c->id === $offer->id)<strong>{{ $c->qid }}</strong>@else<a href="{{ route('admin.quotation.show', $c->id) }}">{{ $c->qid ?: '#' . $c->id }}</a>@endif{{ $loop->last ? '' : ' → ' }}
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    <x-destroy-confirmation-modal />
@endsection
