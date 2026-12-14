@extends('admin.layouts.app', ['title' => 'Expense list'])
@section('panel')
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h5 class="mb-0">@lang('Expense List')</h5>
            <div>
                {{-- Employee claims wait here until someone acts on them. Without
                     this there was no way to reach approve/reject at all. --}}
                @if (($pendingCount ?? 0) > 0 || request('approval_status'))
                    <a href="{{ route('admin.expense.index', ['approval_status' => 'Pending']) }}"
                       class="btn btn-sm float-end ms-2 {{ request('approval_status') === 'Pending' ? 'btn-warning' : 'btn-outline-warning' }}">
                        @lang('Pending Approval')
                        @if (($pendingCount ?? 0) > 0)
                            <span class="badge bg-danger">{{ $pendingCount }}</span>
                        @endif
                    </a>
                    @if (request('approval_status'))
                        <a href="{{ route('admin.expense.index') }}" class="btn btn-outline-secondary btn-sm float-end ms-2">
                            @lang('All')
                        </a>
                    @endif
                @endif
                <a href="{{ route('admin.expense.create') }}" class="btn btn-primary btn-sm float-end ms-2"> <i
                        class="fa fa-plus"></i> @lang('Add New Expense')</a>
            </div>
        </div>
        <div class="card-body">

            {{-- Search box, start/end date, page size and the PDF/Excel buttons
                 all come from the component; only the category filter is
                 specific to this screen, so only it goes in the slot. --}}
            <x-ajax-table :url="route('admin.expense.index')" id="expenseTable" exports date-range
                          placeholder="Invoice, voucher, note or category">
                <div class="col">
                    <select class="form-select select2-filter" name="category_id" aria-label="{{ __('Category') }}"
                            data-placeholder="@lang('All Categories')">
                        <option value="">@lang('All Categories')</option>
                        @foreach ($expensecategories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                                {{ $category->name }}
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
