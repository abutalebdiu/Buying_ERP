@extends('report.print.layouts.app')

@section('title')
Stock Reports
@endsection
@section('content')
<div class="mt-10">
    <table class="table table-hover table-striped">
        <tr>
            <th>@lang('নাম')</th>
            <th>@lang('বিভাগ')</th>
            <th>@lang('ব্র্যান্ড')</th>
            <th>@lang('বর্তমান পরিমাণ')</th>
            <th>@lang('ক্রয় মূল্য')</th>
            <th>@lang('বর্তমান ক্রয় মূল্য')</th>
        </tr>
        @include('report.print.inc.stock')
    </table>
</div>
@endsection


