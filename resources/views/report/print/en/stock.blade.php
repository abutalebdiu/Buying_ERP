@extends('report.print.layouts.app')

@section('title')
Register Report
@endsection
@section('content')
<div class="mt-10">
    <table class="table table-hover table-striped">
        <thead>
            <tr>
                <th>@lang('Name')</th>
                <th>@lang('Category')</th>
                <th>@lang('Brand')</th>
                <th>@lang('Current Quantity')</th>
                <th>@lang('Purchase Value')</th>
                <th>@lang('Current Purchase Value')</th>
            </tr>
        </thead>

        @include('report.print.inc.stock')
    </table>
</div>
@endsection


