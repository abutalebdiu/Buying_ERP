@extends('admin.layouts.app', ['title' => 'Deposit List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Deposit List')
                <a href="{{ route('admin.deposit.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> @lang('Add New Deposit')</a>
            </h6>
        </div>
        <div class="card-body">

            <x-ajax-table :url="route('admin.deposit.index')" id="depositTable" exports date-range
                          placeholder="TNX no, note, method or account">
                <div class="col">
                    <select class="form-select select2-filter" name="account_id" aria-label="{{ __('Account') }}"
                            data-placeholder="@lang('All Accounts')">
                        <option value="">@lang('All Accounts')</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected(request('account_id') == $account->id)>
                                {{ $account->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>

        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
@endsection

@include('admin.partials.select2_init')
