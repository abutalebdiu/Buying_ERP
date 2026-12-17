@extends('user.layouts.app')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <a href="{{ route('user.factory.pos') }}" class="small"><i class="bi bi-arrow-left"></i> @lang('Purchase Orders')</a>
            <h5 class="mb-0 mt-1">@lang('PO') {{ $po->code }}</h5>
            <div class="text-muted small">@lang('Buyer'): {{ $order->buyer ?? '—' }} · @lang('Order') {{ $order->oid ?? '—' }} {{ $order?->po_number ? '(' . $order->po_number . ')' : '' }}</div>
        </div>
        <div class="text-end">
            @include('user.portal.status', ['value' => $po->stage])
            @if ($po->factory_answer)
                <div class="small mt-1">@lang('Your answer'): @include('user.portal.status', ['value' => $po->factory_answer])</div>
            @endif
        </div>
    </div>

    @if ($canAnswer)
        <div class="card border-warning mb-3">
            <div class="card-body">
                <strong>@lang('Please accept this PO, or tell us why you cannot take it.')</strong>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <form method="POST" action="{{ route('user.factory.po.answer', $po->id) }}">
                        @csrf <input type="hidden" name="answer" value="accepted">
                        <button class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> @lang('Accept PO')</button>
                    </form>
                    <form method="POST" action="{{ route('user.factory.po.answer', $po->id) }}" class="d-flex flex-wrap gap-2 flex-grow-1">
                        @csrf <input type="hidden" name="answer" value="declined">
                        <input type="text" name="note" maxlength="500" class="form-control form-control-sm flex-grow-1" style="min-width:12rem"
                               placeholder="@lang('Reason for declining')" aria-label="@lang('Reason for declining')">
                        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle"></i> @lang('Decline')</button>
                    </form>
                </div>
            </div>
        </div>
    @elseif ($po->factory_answer === 'declined' && $po->factory_answer_note)
        <div class="alert alert-secondary small">@lang('You declined this PO'): {{ $po->factory_answer_note }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-muted d-block">@lang('Qty (pcs)')</small><strong>{{ number_format((float) $lines->sum('qty')) }}</strong>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-muted d-block">@lang('PO Value')</small><strong>{{ $currency }} {{ number_format((float) $po->total, 2) }}</strong>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-muted d-block">@lang('PO Date')</small><strong>{{ $po->po_date ? showDateTime($po->po_date, 'd M Y') : '—' }}</strong>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-muted d-block">@lang('Ship Date')</small><strong>{{ $po->ship_on ? showDateTime($po->ship_on, 'd M Y') : '—' }}</strong>
        </div></div></div>
    </div>

    <div class="card mb-3">
        <div class="card-header py-2"><strong class="small">@lang('Styles and Quantities')</strong></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>@lang('Style')</th><th>@lang('Colour')</th><th>@lang('Sizes')</th><th class="text-end">@lang('Qty (pcs)')</th><th class="text-end">@lang('PO Price')</th><th class="text-end">@lang('Amount')</th><th>@lang('Ship Date')</th></tr></thead>
                <tbody>
                    @foreach ($lines as $l)
                        <tr>
                            <td><strong>{{ $l->style_no ?: $l->product }}</strong><div class="text-muted small">{{ $l->description }}</div></td>
                            <td>{{ $l->color ?: '—' }}</td>
                            <td class="small">@foreach ($sizes[$l->order_detail_id ?? ''] ?? [] as $z){{ $z->size }}: {{ number_format((float) $z->qty) }}@if (! $loop->last), @endif @endforeach</td>
                            <td class="text-end">{{ number_format((float) $l->qty) }}</td>
                            <td class="text-end">{{ number_format((float) $l->price, 4) }}</td>
                            <td class="text-end">{{ number_format((float) $l->amount, 2) }}</td>
                            <td>{{ $l->ship_on ? showDateTime($l->ship_on, 'd M Y') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (count($deliveries))
            <div class="card-footer small">
                <strong>@lang('Deliveries'):</strong>
                @foreach ($deliveries as $d){{ $d->delivery_no }} · @lang('Ex-factory') {{ showDateTime($d->ex_factory_on, 'd M Y') }} · {{ number_format((float) $d->qty) }} @lang('pcs')@if (! $loop->last); @endif @endforeach
            </div>
        @endif
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card mb-3">
                <div class="card-header py-2 d-flex justify-content-between">
                    <strong class="small">@lang('Production')</strong>
                    <span class="small text-muted">
                        @foreach ($stages as $k => $v){{ __($v) }}: {{ number_format((float) ($done[$k] ?? 0)) }}@if (! $loop->last) · @endif @endforeach
                    </span>
                </div>
                @if ($canReport)
                    <div class="card-body border-bottom">
                        <form method="POST" action="{{ route('user.factory.po.report', $po->id) }}" enctype="multipart/form-data">
                            @csrf
                            <div class="row g-2">
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1" for="report_on">@lang('Date') <span class="text-danger">*</span></label>
                                    <input id="report_on" type="date" name="report_on" class="form-control form-control-sm" required max="{{ now()->toDateString() }}" value="{{ old('report_on', now()->toDateString()) }}">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1" for="stage">@lang('Stage') <span class="text-danger">*</span></label>
                                    <select id="stage" name="stage" class="form-select form-select-sm" required>
                                        @foreach ($stages as $k => $v)<option value="{{ $k }}" @selected(old('stage') === $k)>@lang($v)</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1" for="qty">@lang('Qty (pcs)') <span class="text-danger">*</span></label>
                                    <input id="qty" type="number" name="qty" min="1" step="1" class="form-control form-control-sm" required value="{{ old('qty') }}">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1" for="defect_qty">@lang('Defects (pcs)') <span class="text-danger">*</span></label>
                                    <input id="defect_qty" type="number" name="defect_qty" min="0" step="1" class="form-control form-control-sm" required value="{{ old('defect_qty', 0) }}">
                                </div>
                                @if (count($colors) > 1)
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small mb-1" for="color_id">@lang('Colour')</label>
                                        <select id="color_id" name="color_id" class="form-select form-select-sm">
                                            <option value="">@lang('All colours')</option>
                                            @foreach ($colors as $id => $name)<option value="{{ $id }}" @selected((string) old('color_id') === (string) $id)>{{ $name }}</option>@endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="col-12 {{ count($colors) > 1 ? 'col-md-8' : '' }}">
                                    <label class="form-label small mb-1" for="remarks">@lang('Remarks')</label>
                                    <input id="remarks" type="text" name="remarks" maxlength="1000" class="form-control form-control-sm" value="{{ old('remarks') }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small mb-1" for="files">@lang('Photos') <span class="text-muted">(@lang('up to') 10, {{ $maxMb }} MB @lang('each'))</span></label>
                                    <input id="files" type="file" name="files[]" multiple accept="image/*,.pdf" capture="environment" class="form-control form-control-sm">
                                </div>
                            </div>
                            <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-plus-circle"></i> @lang('Save Production')</button>
                        </form>
                    </div>
                @endif
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>@lang('Date')</th><th>@lang('Stage')</th><th>@lang('Colour')</th><th class="text-end">@lang('Qty')</th><th class="text-end">@lang('Defects')</th><th>@lang('Photos')</th></tr></thead>
                        <tbody>
                            @forelse ($updates as $u)
                                <tr>
                                    <td>{{ showDateTime($u->report_on, 'd M Y') }}</td>
                                    <td>{{ __($stages[$u->stage ?? ''] ?? ucfirst($u->stage)) }}</td>
                                    <td>{{ $u->color ?: '—' }}</td>
                                    <td class="text-end">{{ number_format((float) $u->qty) }}</td>
                                    <td class="text-end">{{ number_format((float) $u->defect_qty) }}</td>
                                    <td class="small">
                                        @foreach ($photos[$u->id] ?? [] as $f)<a href="{{ route('user.portal.file', $f->id) }}" target="_blank" rel="noopener"><i class="bi bi-image"></i></a> @endforeach
                                        @if ($u->remarks)<div class="text-muted">{{ $u->remarks }}</div>@endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">@lang('No production reported yet.')</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="card mb-3">
                <div class="card-header py-2"><strong class="small">@lang('Invoice and Papers')</strong></div>
                <div class="card-body py-2">
                    @include('user.portal.files', ['files' => $files])
                    @if ($canUpload)
                        <form method="POST" action="{{ route('user.factory.po.upload', $po->id) }}" enctype="multipart/form-data" class="mt-2 border-top pt-2">
                            @csrf
                            <div class="row g-2">
                                <div class="col-5">
                                    <label class="form-label small mb-1" for="category">@lang('Kind')</label>
                                    <select id="category" name="category" class="form-select form-select-sm" required>
                                        @foreach (['Invoice', 'Document', 'Photo', 'Certificate', 'Test Report'] as $c)<option value="{{ $c }}">@lang($c)</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-7">
                                    <label class="form-label small mb-1" for="pofiles">@lang('Files') <span class="text-danger">*</span></label>
                                    <input id="pofiles" type="file" name="files[]" multiple required class="form-control form-control-sm">
                                </div>
                            </div>
                            <button class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-upload"></i> @lang('Send File')</button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-header py-2"><strong class="small">@lang('QC Results')</strong></div>
                <ul class="list-group list-group-flush small">
                    @forelse ($inspections as $i)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span>{{ $i->code }} · {{ __(ucfirst(str_replace('_', ' ', $i->type))) }} · {{ showDateTime($i->inspected_on, 'd M Y') }}</span>
                                @include('user.portal.status', ['value' => $i->result])
                            </div>
                            <div class="text-muted">@lang('Lot') {{ number_format((float) $i->lot_qty) }} · @lang('Checked') {{ number_format((float) $i->sample_qty) }} · @lang('Critical') {{ (int) $i->critical }} · @lang('Major') {{ (int) $i->major }} · @lang('Minor') {{ (int) $i->minor }}</div>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">@lang('No inspection finished yet.')</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
