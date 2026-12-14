{{-- $layout is false for Excel and CSV, which want the table alone: PhpSpreadsheet's HTML reader cannot load a whole
     <!DOCTYPE html> page (RPT-06). The figures are plain numbers there, so a cell can be summed. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Purchases &amp; Sell
@endsection
@section('content')
@php
    $fmt = fn ($v) => $layout ? number_format($v, 3) : round((float) $v, 3);
@endphp
<div class="mt-10">
    <table class="table table-hover table-striped">
        <thead>
            <tr>
                <th>@lang('Section')</th>
                <th>@lang('Item')</th>
                <th class="text-end">@lang('Amount')</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>@lang('Purchase')</td><td>@lang('Total Purchase:')</td><td class="text-end">{{ $fmt($data['total_purchase']) }}</td></tr>
            <tr><td>@lang('Purchase')</td><td>@lang('Purchase Including tax:')</td><td class="text-end">{{ $fmt($data['purches_include_tax']) }}</td></tr>
            <tr><td>@lang('Purchase')</td><td>@lang('Total Purchase Discount:')</td><td class="text-end">{{ $fmt($data['purchese_discount']) }}</td></tr>
            <tr><td>@lang('Purchase')</td><td>@lang('Purchase Due:')</td><td class="text-end">{{ $fmt($data['purches_due']) }}</td></tr>
            <tr><td>@lang('Sell')</td><td>@lang('Total Sale:')</td><td class="text-end">{{ $fmt($data['total_sale']) }}</td></tr>
            <tr><td>@lang('Sell')</td><td>@lang('Sale Including tax:')</td><td class="text-end">{{ $fmt($data['sale_include_sale_tax']) }}</td></tr>
            <tr><td>@lang('Sell')</td><td>@lang('Total Sell Vat:')</td><td class="text-end">{{ $fmt($data['sale_vat']) }}</td></tr>
            <tr><td>@lang('Sell')</td><td>@lang('Total Sell Discount:')</td><td class="text-end">{{ $fmt($data['sale_discount']) }}</td></tr>
            <tr><td>@lang('Sell')</td><td>@lang('Sale Due:')</td><td class="text-end">{{ $fmt($data['sale_due']) }}</td></tr>
            <tr><td>@lang('Overall')</td><td>@lang('Sale - Purchase:')</td><td class="text-end">{{ $fmt($data['total_sale'] - $data['total_purchase']) }}</td></tr>
            <tr><td>@lang('Overall')</td><td>@lang('Due amount:')</td><td class="text-end">{{ $fmt($data['sale_due'] - $data['purches_due']) }}</td></tr>
        </tbody>
    </table>
</div>
@endsection
