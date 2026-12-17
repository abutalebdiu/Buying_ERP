{{--
    QC on the order merchandising page (design 7.7): the order's inspections with their result,
    whether each delivery has passed its final inspection, and the lab tests of the order's styles.
    Expects $order and $here (this page's path, to come back to after adding).
--}}
@php
    use App\Support\Qc;
    use Illuminate\Support\Facades\DB;

    $inspections = DB::table('inspections as i')->leftJoin('users as f', 'f.id', '=', 'i.factory_id')
        ->where('i.order_id', $order->id)->whereNull('i.deleted_at')->orderByDesc('i.inspected_on')->orderByDesc('i.id')
        ->get(['i.id', 'i.code', 'i.type', 'i.inspected_on', 'f.code as factory', 'i.lot_qty', 'i.sample_qty', 'i.critical', 'i.major', 'i.minor', 'i.result', 'i.order_delivery_id']);
    $deliveries = DB::table('order_deliveries')->where('order_id', $order->id)->whereNull('deleted_at')->orderBy('delivery_no')->get(['id', 'delivery_no', 'qty', 'ex_factory_on']);
    $finals = Qc::finalByDelivery($order->id);
    $styleIds = DB::table('order_details')->where('order_id', $order->id)->whereNull('deleted_at')->whereNotNull('style_id')->pluck('style_id');
    $labTests = DB::table('lab_tests as t')->leftJoin('styles as s', 's.id', '=', 't.style_id')->leftJoin('users as l', 'l.id', '=', 't.lab_id')
        ->whereNull('t.deleted_at')->where(fn ($q) => $q->where('t.order_id', $order->id)->orWhere(fn ($q) => $q->whereNull('t.order_id')->whereIn('t.style_id', $styleIds)))
        ->orderByDesc('t.sent_on')->get(['t.id', 's.style_no', 'l.code as lab', 't.test_type', 't.result', 't.sent_on']);
    $testTypes = config('crud.column_options.lab_tests.test_type', []);
    $canInspect = in_array($order->order_status ?: 'Draft', Qc::QC_ORDER_STATUSES, true);
    $notCleared = $deliveries->filter(fn ($d) => ($finals[$d->id]['result'] ?? null) !== 'pass')->count();
@endphp
<div class="col-12">
    <div class="card h-100 mb-0">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="erp-icon erp-icon-sm"><i class="bi bi-patch-check"></i></span>
                <h6 class="erp-title mb-0">@lang('QC & Lab Tests')</h6>
                @if ($deliveries->count())
                    <span class="badge {{ $notCleared ? 'bg-warning text-dark' : 'bg-success' }}">
                        {{ $notCleared ? __(':n of :t deliveries not yet cleared by final inspection', ['n' => $notCleared, 't' => $deliveries->count()]) : __('Every delivery passed final inspection') }}
                    </span>
                @endif
            </div>
            <div class="d-flex gap-2">
                @if ($canInspect && adminCan('admin.inspection.create'))
                    <a href="{{ route('admin.inspection.create', ['order_id' => $order->id, 'return_to' => $here]) }}" class="btn btn-primary btn-sm"><i class="bi bi-clipboard2-plus"></i> @lang('Inspection')</a>
                @endif
                @if (adminCan('admin.labtest.create'))
                    <a href="{{ route('admin.labtest.create', ['order_id' => $order->id, 'return_to' => $here]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-eyedropper"></i> @lang('Lab Test')</a>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-12 col-xl-8">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>@lang('Inspection')</th><th>@lang('Type')</th><th>@lang('Date')</th><th>@lang('Factory')</th><th class="text-end">@lang('Lot / Sample')</th><th class="text-end">@lang('C / Ma / Mi')</th><th>@lang('Result')</th></tr>
                            </thead>
                            <tbody>
                            @forelse ($inspections as $i)
                                <tr>
                                    <td>@if (adminCan('admin.inspection.show'))<a href="{{ route('admin.inspection.show', $i->id) }}" class="fw-semibold">{{ $i->code }}</a>@else {{ $i->code }} @endif</td>
                                    <td>{{ __(Qc::TYPES[$i->type ?? ''] ?? $i->type) }}</td>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($i->inspected_on)->format('d M Y') }}</td>
                                    <td>{{ $i->factory }}</td>
                                    <td class="text-end">{{ number_format((float) $i->lot_qty) }} / {{ number_format((float) $i->sample_qty) }}</td>
                                    <td class="text-end">{{ (int) $i->critical }} / {{ (int) $i->major }} / {{ (int) $i->minor }}</td>
                                    <td>
                                        @if ($i->result)
                                            <span class="badge bg-{{ Qc::RESULT_COLORS[$i->result ?? ''] ?? 'secondary' }}">{{ __(Qc::RESULT_LABELS[$i->result ?? ''] ?? $i->result) }}</span>
                                        @else
                                            <span class="badge bg-warning text-dark">@lang('In progress')</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">
                                    {{ $canInspect ? __('No inspection yet.') : __('Inspections are made once the order is confirmed.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-xl-4">
                    @if ($deliveries->count())
                        <div class="small text-muted text-uppercase mb-2">@lang('Final inspection by delivery')</div>
                        <ul class="list-group list-group-flush mb-3">
                            @foreach ($deliveries as $d)
                                @php($f = $finals[$d->id] ?? null)
                                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                    <span>@lang('Delivery') {{ $d->delivery_no }} <span class="text-muted small">· {{ number_format((float) $d->qty) }} @lang('pcs')</span></span>
                                    @if (! $f)
                                        <span class="badge bg-light text-dark">@lang('Not inspected')</span>
                                    @elseif ($f['result'] === 'pass')
                                        <span class="badge bg-success"><i class="bi bi-check-lg"></i> @lang('Cleared to ship')</span>
                                    @else
                                        <span class="badge bg-danger">@lang('Failed') · {{ $f['code'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="small text-muted text-uppercase mb-2">@lang('Lab tests')</div>
                    @forelse ($labTests as $t)
                        <div class="d-flex justify-content-between small py-1 border-bottom">
                            <span>@if (adminCan('admin.labtest.show'))<a href="{{ route('admin.labtest.show', $t->id) }}">{{ $t->style_no }}</a>@else {{ $t->style_no }} @endif · {{ __($testTypes[$t->test_type ?? ''] ?? $t->test_type) }} <span class="text-muted">· {{ $t->lab }}</span></span>
                            <span class="badge bg-{{ ['pass' => 'success', 'fail' => 'danger'][$t->result ?? ''] ?? 'secondary' }}">{{ __(['pending' => 'Waiting', 'pass' => 'Pass', 'fail' => 'Fail'][$t->result ?? ''] ?? $t->result) }}</span>
                        </div>
                    @empty
                        <div class="small text-muted">@lang('No lab test for this order\'s styles yet.')</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
