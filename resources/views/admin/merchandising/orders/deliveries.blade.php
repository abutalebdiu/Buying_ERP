@extends('admin.layouts.app', ['title' => 'Add Deliveries'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $num = fn ($x) => rtrim(rtrim(number_format((float) $x, 3, '.', ''), '0'), '.');
        $modes = ['sea' => 'Sea', 'air' => 'Air', 'sea_air' => 'Sea-air', 'road' => 'Road', 'courier' => 'Courier'];
        $count = max(5, count((array) old('rows', [])));
        $bad = fn ($f) => $errors->has($f) ? ' is-invalid' : '';
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-truck"></i></span>
                    <div><h5 class="erp-title">@lang('Add Deliveries') · {{ $order->oid ?: '#' . $order->id }}</h5>
                        <div class="erp-sub">@lang('Several shipment dates at once. Rows left empty are skipped.')
                            @lang('Order qty') {{ $num($lines->sum('qty')) }}@if ((float) $order->tolerance_pct) · @lang('ship tolerance') {{ $num($order->tolerance_pct) }}%@endif
                            · @lang('already planned') {{ $num($existing->sum('qty')) }}</div></div>
                </div>
                <a href="{{ route('admin.ordermerch.show', $order->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> @lang('Back to order')</a>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2">@foreach (collect($errors->all())->unique()->take(6) as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <form method="POST" action="{{ route('admin.ordermerch.savedeliveries', $order->id) }}">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead class="table-light"><tr>
                                <th style="width:80px">@lang('No.')</th><th>@lang('Order Line')</th><th>@lang('Ex Factory On')</th><th>@lang('ETD')</th>
                                <th style="width:120px">@lang('Qty')</th><th>@lang('Ship Mode')</th><th>@lang('Destination Port')</th>
                            </tr></thead>
                            <tbody>
                            @for ($i = 0; $i < $count; $i++)
                                @php $f = fn ($k) => "rows.$i.$k"; $o = fn ($k, $d = null) => old("rows.$i.$k", $d); @endphp
                                <tr>
                                    <td><input type="number" min="1" max="99" name="rows[{{ $i }}][delivery_no]" class="form-control form-control-sm{{ $bad($f('delivery_no')) }}"
                                        value="{{ $o('delivery_no') }}" placeholder="{{ $next + $i }}" data-no="{{ $next + $i }}"></td>
                                    <td><select name="rows[{{ $i }}][order_detail_id]" class="form-select form-select-sm{{ $bad($f('order_detail_id')) }}">
                                        <option value="">@lang('Whole order')</option>
                                        @foreach ($lines as $l)<option value="{{ $l->id }}" @selected((string) $o('order_detail_id') === (string) $l->id)>{{ $styles[$l->style_id ?? ''] ?? ('#' . $l->id) }}{{ $l->color_id ? ' · ' . ($colors[$l->color_id ?? ''] ?? '') : '' }} ({{ $num($l->qty) }})</option>@endforeach
                                    </select></td>
                                    <td><input type="date" name="rows[{{ $i }}][ex_factory_on]" value="{{ $o('ex_factory_on') }}" class="form-control form-control-sm{{ $bad($f('ex_factory_on')) }}"></td>
                                    <td><input type="date" name="rows[{{ $i }}][etd]" value="{{ $o('etd') }}" class="form-control form-control-sm{{ $bad($f('etd')) }}"></td>
                                    <td><input type="number" min="0" step="any" name="rows[{{ $i }}][qty]" value="{{ $o('qty') }}" class="form-control form-control-sm text-end{{ $bad($f('qty')) }}"></td>
                                    <td><select name="rows[{{ $i }}][ship_mode]" class="form-select form-select-sm{{ $bad($f('ship_mode')) }}">
                                        @foreach ($modes as $k => $v)<option value="{{ $k }}" @selected($o('ship_mode', $order->ship_mode ?? 'sea') === $k)>@lang($v)</option>@endforeach
                                    </select></td>
                                    <td><select name="rows[{{ $i }}][destination_port_id]" class="form-select form-select-sm{{ $bad($f('destination_port_id')) }}">
                                        <option value="">@lang('Select one')</option>
                                        @foreach ($ports as $id => $name)<option value="{{ $id }}" @selected((string) $o('destination_port_id', $order->destination_port_id) === (string) $id)>{{ $name }}</option>@endforeach
                                    </select></td>
                                </tr>
                            @endfor
                            </tbody>
                        </table>
                    </div>
                    <div class="form-text mb-2">@lang('A row with a date or a quantity is saved; leave the number empty to take the one shown in grey.')</div>
                    <button class="btn btn-primary"><i class="bi bi-check2"></i> @lang('Save Deliveries')</button>
                </form>
            </div>
        </div>
    </div>
@endsection
