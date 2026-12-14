@extends('admin.layouts.app', ['title' => 'Provident Fund Control Account'])

@section('panel')
    @include('admin.orders.documents.errors')

    <div class="alert alert-{{ $control['agrees'] ? 'success' : 'danger' }}">
        <i class="bi {{ $control['agrees'] ? 'bi-check2-circle' : 'bi-exclamation-triangle' }}"></i>
        @if ($control['agrees'])
            @lang('The books agree with every member’s balance.')
        @else
            @lang('The books do not agree with the members’ balances. The rows with a difference are listed below.')
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0"><i class="bi bi-check2-square"></i> @lang('Control Account')</h6>
        </div>
        <div class="card-body">
            @include('admin.hr.providentfunds.inc.report_bar')
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include($table)
            </div>
        </div>
    </div>
@endsection

@include('admin.hr.providentfunds.inc.report_style')
