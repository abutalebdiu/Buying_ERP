@extends('admin.layouts.app', ['title' => 'Quotation list'])
@section('panel')
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h6 class="mb-0 text-capitalize">
                Quotation List
            </h6>
            <div>
                {{-- Employee submissions wait here until someone acts on them --}}
                @if (($pendingCount ?? 0) > 0 || request('approval_status'))
                    <a href="{{ route('admin.quotation.index', ['approval_status' => 'Pending']) }}"
                       class="btn btn-sm float-end ms-2 {{ request('approval_status') === 'Pending' ? 'btn-warning' : 'btn-outline-warning' }}">
                        @lang('Pending Approval')
                        @if (($pendingCount ?? 0) > 0)
                            <span class="badge bg-danger">{{ $pendingCount }}</span>
                        @endif
                    </a>
                    @if (request('approval_status'))
                        <a href="{{ route('admin.quotation.index') }}" class="btn btn-outline-secondary btn-sm float-end ms-2">
                            @lang('All')
                        </a>
                    @endif
                @endif
                <a href="{{ route('admin.quotation.create') }}" class="btn btn-outline-primary btn-sm float-end ms-2"> <i
                        class="fa fa-plus"></i> New Quotation</a>
            </div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.quotation.index')" id="quotationTable" exports date-range
                          placeholder="QID or customer">
                @if (request('approval_status'))
                    <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                @endif
            </x-ajax-table>
        </div>
    </div>


    <x-destroy-confirmation-modal />
@endsection
