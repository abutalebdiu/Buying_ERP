@extends('admin.layouts.app', ['title' => 'Cost Sheet Revision'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $snap = $revision->snapshot ?? [];
        $sheet = $snap['sheet'] ?? [];
        $cur = $snap['currency'] ?? '';
        $money = fn ($v, $d = 4) => number_format((float) $v, $d);
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-clock-history"></i></span>
                    <div>
                        <h5 class="erp-title">{{ $sheet['code'] ?? '' }} · @lang('Revision') {{ $revision->revision }}</h5>
                        <div class="erp-sub">@lang('Saved') {{ optional($revision->created_at)->format('d M Y h:i A') }} · {{ $revision->reason }}</div>
                    </div>
                </div>
                <a href="{{ route('admin.costsheet.show', $revision->cost_sheet_id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> @lang('Back to the cost sheet')</a>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-6 col-md-3"><dt>@lang('Order Qty')</dt><dd>{{ $money($sheet['qty'] ?? 0, 0) }}</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Factory price') ({{ $cur }})</dt><dd>{{ $money($sheet['factory_price'] ?? 0) }}</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Commission')</dt><dd>{{ __(\App\Support\Commission::BASES[$sheet['commission_basis'] ?? ''] ?? '-') }} {{ isset($sheet['commission_rate']) ? rtrim(rtrim(number_format((float) $sheet['commission_rate'], 4), '0'), '.') : '' }}</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Final FOB price') ({{ $cur }})</dt><dd>{{ $money($sheet['final_price'] ?? 0) }}</dd></div>
                </dl>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-header"><h6 class="erp-title mb-0">@lang('Lines at that time')</h6></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>@lang('SL')</th><th>@lang('Cost Head')</th><th>@lang('Product')</th><th class="text-end">@lang('Consumption')</th><th class="text-end">@lang('Unit Price')</th><th class="text-end">@lang('Amount')</th></tr></thead>
                        <tbody>
                        @forelse ($snap['items'] ?? [] as $line)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $line['cost_head'] ?? '' }}</td>
                                <td>{{ $line['product'] ?? '-' }}</td>
                                <td class="text-end">{{ $money($line['consumption'] ?? 0, 3) }}</td>
                                <td class="text-end">{{ $money($line['unit_price'] ?? 0) }}</td>
                                <td class="text-end">{{ $money($line['amount'] ?? 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">@lang('No lines were saved with this revision.')</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
