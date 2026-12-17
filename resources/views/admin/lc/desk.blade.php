@extends('admin.layouts.app', ['title' => 'LC Desk'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Export;
        use App\Support\Lc;
        use Carbon\Carbon;
        $cards = [
            ['Open LCs', number_format($totals->own + $totals->factory), __(':o own · :f factory (tracking)', ['o' => $totals->own, 'f' => $totals->factory]), 'bi-bank', 'primary'],
            ['Ship or Expire Soon', number_format($totals->watch), $totals->expired ? __(':n expired', ['n' => $totals->expired]) : __('Within :n days', ['n' => Lc::warnDays()]), 'bi-alarm', $totals->watch ? 'warning' : 'success'],
            ['BTB Bills Due', 'BDT ' . Export::money($totals->btb_due), $totals->btb_overdue ? __(':n past maturity', ['n' => $totals->btb_overdue]) : __('Paid at maturity, export money or not'), 'bi-calendar-event', $totals->btb_overdue ? 'danger' : ($totals->btb_due > 0 ? 'warning' : 'success')],
            ['With the Bank', number_format($totals->at_bank), $totals->disc ? __(':n open discrepancies', ['n' => $totals->disc]) : __('No open discrepancy'), 'bi-send-check', $totals->disc ? 'danger' : 'info'],
        ];
        $d = fn ($v) => $v ? Carbon::parse($v)->format('d M Y') : '-';
        $party = fn ($own) => $own ? '<span class="badge bg-primary">' . e(__('Own')) . '</span>' : '<span class="badge bg-light text-dark border">' . e(__('Factory')) . '</span>';
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card mt-3">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-alarm"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('LCs to Watch')</h5>
                                <div class="erp-sub">{{ __('Last shipment or expiry within :n days, after accepted amendments.', ['n' => Lc::warnDays()]) }}</div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @if (adminCan('admin.lc.create'))<a href="{{ route('admin.lc.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> @lang('New LC')</a>@endif
                            @if (adminCan('admin.lcdocumentsubmission.create'))<a href="{{ route('admin.lcdocumentsubmission.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-send"></i> @lang('Documents to Bank')</a>@endif
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($watch->isEmpty())
                            <div class="text-muted small">@lang('No open LC ships or expires soon.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr>
                                        <th>@lang('LC')</th><th>@lang('Buyer')</th><th class="text-end">@lang('Amount')</th>
                                        <th>@lang('Last Shipment / Expiry')</th><th>@lang('Status')</th>
                                    </tr></thead>
                                    <tbody>
                                    @foreach ($watch as $l)
                                        <tr>
                                            <td>
                                                @if (adminCan('admin.lc.show'))<a href="{{ route('admin.lc.show', $l->id) }}" class="fw-semibold">{{ $l->lc_no }}</a>@else<span class="fw-semibold">{{ $l->lc_no }}</span>@endif
                                                <div>{!! $party($l->is_own) !!} @if (! $l->is_own)<span class="small text-muted">{{ $l->factory }}</span>@endif</div>
                                            </td>
                                            <td>{{ $l->buyer }}</td>
                                            <td class="text-end text-nowrap">{{ Export::currencyCode($l->currency_id) }} {{ Export::money($l->cur_amount) }}<div class="small text-muted">{{ __('Drawn :a', ['a' => Export::money($l->drawn)]) }}</div></td>
                                            <td class="text-nowrap"><span class="{{ $l->cur_last_ship && Carbon::parse($l->cur_last_ship)->lt(now()->startOfDay()) ? 'text-danger' : '' }}">{{ $d($l->cur_last_ship) }}</span><div class="small text-muted">{{ __('Expires :d', ['d' => $d($l->cur_expires)]) }}</div></td>
                                            <td>{!! Lc::badge($l->state, $l->state_label) !!}<div class="small text-muted">{{ $l->state_detail }}</div></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-arrow-left-right"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('BTB Bills to Pay')</h5>
                            <div class="erp-sub">@lang('Supplier bills under back-to-back LCs, by maturity. Bangladesh Bank: paid at maturity even if the export money has not come.')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($bills->isEmpty())
                            <div class="text-muted small">@lang('No unpaid BTB bill.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr>
                                        <th>@lang('BTB LC')</th><th>@lang('Supplier')</th><th>@lang('Bill')</th><th class="text-end">@lang('Amount')</th><th>@lang('Maturity')</th>
                                    </tr></thead>
                                    <tbody>
                                    @foreach ($bills as $a)
                                        <tr>
                                            <td>
                                                @if (adminCan('admin.btblc.show'))<a href="{{ route('admin.btblc.show', $a->btb_lc_id) }}" class="fw-semibold">{{ $a->btb_no }}</a>@else<span class="fw-semibold">{{ $a->btb_no }}</span>@endif
                                                <div>{!! $party($a->is_own === null ? (bool) $a->sales_contract_id : $a->is_own) !!}</div>
                                            </td>
                                            <td>{{ $a->supplier }}</td>
                                            <td>{{ $a->bill_no }}<div class="small text-muted">{{ __('Docs :d', ['d' => $d($a->docs_received_on)]) }}</div></td>
                                            <td class="text-end text-nowrap">{{ Export::currencyCode($a->currency_id) }} {{ Export::money($a->amount) }}</td>
                                            <td class="text-nowrap">{{ $d($a->maturity_on) }}<div>{!! Lc::badge($a->state, $a->state_label) !!}</div></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-send-check"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Documents with the Bank')</h5>
                            <div class="erp-sub">@lang('The bank replies within five banking days (UCP 600 art. 14 b); Friday and Saturday are not banking days.')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($subs->isEmpty())
                            <div class="text-muted small">@lang('No documents with the bank.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light"><tr>
                                        <th>@lang('Ref. / LC')</th><th class="text-end">@lang('Amount')</th><th>@lang('Submitted / Reply By')</th><th>@lang('Status')</th>
                                    </tr></thead>
                                    <tbody>
                                    @foreach ($subs as $x)
                                        <tr>
                                            <td>@if (adminCan('admin.lcdocumentsubmission.show'))<a href="{{ route('admin.lcdocumentsubmission.show', $x->id) }}" class="fw-semibold">{{ $x->code }}</a>@else<span class="fw-semibold">{{ $x->code }}</span>@endif
                                                <div class="small text-muted">{{ $x->lc_no }}</div><div class="small text-muted">{{ collect([$x->ci, $x->bill_no])->filter()->implode(' · ') }}</div></td>
                                            <td class="text-end text-nowrap">{{ Export::currencyCode($x->currency_id) }} {{ Export::money($x->amount) }}</td>
                                            <td class="text-nowrap">{{ $d($x->submitted_on) }}<div class="small {{ ! $x->accepted_on && $x->reply_by->lt(now()->startOfDay()) ? 'text-danger fw-semibold' : 'text-muted' }}">{{ __('Reply by :d', ['d' => $x->reply_by->format('d M Y')]) }}</div></td>
                                            <td>{!! Lc::badge($x->state, $x->state_label) !!}@if ($x->open_disc)<span class="badge bg-danger ms-1">{{ trans_choice(':n discrepancy|:n discrepancies', $x->open_disc, ['n' => $x->open_disc]) }}</span>@endif @if ($x->maturity_on)<div class="small text-muted">{{ __('Maturity :d', ['d' => $d($x->maturity_on)]) }}</div>@endif</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-bank2"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Bank Limits & Packing Credit')</h5>
                            <div class="erp-sub">{{ __('Packing credit outstanding BDT :a', ['a' => Export::money($totals->pc)]) }}@if ($totals->pc_late) · <span class="text-danger">{{ __(':n past due', ['n' => $totals->pc_late]) }}</span>@endif</div>
                            @unless ($settings['lc.bonded_exporter'])<div class="erp-sub text-muted">@lang('Bonded exporter is off: no new packing credit or EDF.')</div>@endunless
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse ($facilities as $f)
                            @php $pct = (float) $f->base_amount > 0 ? min(100, round($f->used / (float) $f->base_amount * 100)) : 0; @endphp
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small">
                                    <span>@if (adminCan('admin.bankfacility.show'))<a href="{{ route('admin.bankfacility.show', $f->id) }}" class="fw-semibold">{{ $f->bank_name }}</a>@else<span class="fw-semibold">{{ $f->bank_name }}</span>@endif · {{ __(Lc::FACILITY_TYPES[$f->facility_type ?? ''] ?? (string) $f->facility_type) }}</span>
                                    <span class="text-muted">{{ __('until :d', ['d' => $d($f->valid_until)]) }}</span>
                                </div>
                                <div class="progress my-1" style="height:.5rem"><div class="progress-bar bg-{{ $pct >= 90 ? 'danger' : ($pct >= 70 ? 'warning' : 'success') }}" style="width: {{ $pct }}%"></div></div>
                                <div class="small text-muted">{{ __('BDT :u used of :l', ['u' => Export::money($f->used), 'l' => Export::money($f->base_amount)]) }}</div>
                            </div>
                        @empty
                            <div class="text-muted small">@lang('No bank limit recorded.')</div>
                        @endforelse
                    </div>
                </div>

                <div class="card mt-3" id="banking-rules">
                    <div class="card-header d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-sliders"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Banking Rules')
                                @if ($settings['lc.bonded_exporter'])<span class="badge bg-success ms-1">@lang('Bonded exporter: On')</span>@else<span class="badge bg-secondary ms-1">@lang('Bonded exporter: Off')</span>@endif
                            </h5>
                            <div class="erp-sub">@lang('What the LC forms check. Agree the BTB limit with your bank.')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (adminCan('admin.lc.desk.settings'))
                            <form method="POST" action="{{ route('admin.lc.desk.settings') }}">
                                @csrf
                                @foreach (\App\Http\Controllers\Admin\Lc\LcDeskController::SETTINGS as $key => [$label])
                                    @php $field = str_replace('.', '_', $key); @endphp
                                    @if ($key === 'lc.bonded_exporter')
                                        <div class="form-check form-switch mb-3">
                                            <input type="hidden" name="{{ $field }}" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="{{ $field }}" name="{{ $field }}" value="1" @checked(old($field, $settings[$key]))>
                                            <label class="form-check-label" for="{{ $field }}">{{ __($label) }}</label>
                                            <div class="form-text">@lang('On: the company has a bonded warehouse licence, so BTB LCs and packing credit/EDF can be taken on our own LCs and contracts, within the limits below. Off: only the factory\'s BTB LCs are tracked (D08); records already made stay.')</div>
                                            <div class="form-text">চালু: কোম্পানির বন্ডেড ওয়্যারহাউস লাইসেন্স আছে, নিজের LC বা কন্ট্রাক্টে BTB LC আর প্যাকিং ক্রেডিট/EDF নেওয়া যাবে। বন্ধ: শুধু ফ্যাক্টরির BTB LC ট্র্যাক হবে; আগের রেকর্ড থাকবে।</div>
                                        </div>
                                    @else
                                        <div class="mb-2">
                                            <label class="form-label small mb-1" for="{{ $field }}">{{ __($label) }}</label>
                                            <input type="number" step="any" class="form-control form-control-sm @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $settings[$key]) }}">
                                            @error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                        </div>
                                    @endif
                                @endforeach
                                <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-check2"></i> @lang('Save Rules')</button>
                            </form>
                        @else
                            <ul class="small mb-0 ps-3">
                                @foreach (\App\Http\Controllers\Admin\Lc\LcDeskController::SETTINGS as $key => [$label])
                                    <li>{{ __($label) }}: <strong>{{ $key === 'lc.bonded_exporter' ? ($settings[$key] ? __('Yes') : __('No')) : $settings[$key] }}</strong></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
