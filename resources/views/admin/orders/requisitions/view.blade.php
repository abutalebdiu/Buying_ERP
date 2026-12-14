@extends('admin.layouts.app', ['title' => $listTitle])
@section('panel')
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h6 class="mb-0 text-capitalize">
                {{ __($listTitle) }}
            </h6>
            <div>
                {{-- Employee submissions wait here until someone acts on them --}}
                @if (($pendingCount ?? 0) > 0 || request('approval_status'))
                    <a href="{{ route('admin.requisition.index', ['approval_status' => 'Pending']) }}"
                       class="btn btn-sm float-end ms-2 {{ request('approval_status') === 'Pending' ? 'btn-warning' : 'btn-outline-warning' }}">
                        @lang('Pending Approval')
                        @if (($pendingCount ?? 0) > 0)
                            <span class="badge bg-danger">{{ $pendingCount }}</span>
                        @endif
                    </a>
                    @if (request('approval_status'))
                        <a href="{{ route('admin.requisition.index') }}" class="btn btn-outline-secondary btn-sm float-end ms-2">
                            @lang('All')
                        </a>
                    @endif
                @endif
                <a href="{{ route('admin.requisition.create') }}" class="btn btn-outline-primary btn-sm float-end ms-2"> <i
                        class="fa fa-plus"></i> New Requisition</a>
            </div>
        </div>
        <div class="card-body">
            <p class="small text-muted mb-2">
                @if ($awaitingReturn)
                    @lang('All issued requisitions whose return is not recorded yet, of any date.')
                @elseif ($approval_status)
                    @lang('All dates.')
                @else
                    @lang('Showing today and yesterday. Choose dates to see older records.')
                @endif
            </p>
            <x-ajax-table :url="route($awaitingReturn ? 'admin.requisition.pending' : 'admin.requisition.index')"
                          id="requisitionTable" exports date-range placeholder="RUID or employee">
                <div class="col">
                    <select name="employee_id" class="form-select" aria-label="@lang('Employee')">
                        <option value="">@lang('All Employees')</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((string) request('employee_id') === (string) $employee->id)>
                                {{ $employee->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @if (request('approval_status'))
                    <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                @endif
            </x-ajax-table>
        </div>
    </div>


    <x-destroy-confirmation-modal />
@endsection
