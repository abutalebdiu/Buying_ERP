@extends('admin.layouts.app', ['title' => 'Festival Bonus'])

@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Festival Bonus')</h6>
            <a href="{{ route('admin.festivalbonus.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> @lang('New Occasion')
            </a>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.festivalbonus.index')" id="festivalBonusTable" exports date-range
                          placeholder="Occasion name, note or year" />
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
