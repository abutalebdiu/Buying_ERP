@extends('admin.layouts.app', ['title' => 'Festival Bonus Payments'])

@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Festival Bonus Payments')</h6>
            <a href="{{ route('admin.festivalbonus.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Occasions')
            </a>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.festivalbonuspayment.index')" id="bonusPaymentTable" exports date-range
                          placeholder="TNX no, employee or note">
                <div class="col">
                    <select name="festival_bonus_id" class="form-select" aria-label="{{ __('Occasion') }}">
                        <option value="">@lang('All Occasions')</option>
                        @foreach ($festivalbonuses as $bonus)
                            <option value="{{ $bonus->id }}" @selected(request('festival_bonus_id') == $bonus->id)>
                                {{ $bonus->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
