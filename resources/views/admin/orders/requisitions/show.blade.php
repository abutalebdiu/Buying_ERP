@extends('admin.layouts.app', ['title' => 'Requisition Detail'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.orders.documents.approval', ['record' => $requisition, 'route' => 'admin.requisition'])

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Requisition Detail') — {{ $requisition->ruid }}</h5></div></div>
            @if ($requisition->isClosed())
                <a href="{{ route('admin.requisition.return', $requisition->id) }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-undo"></i> @lang('Edit Return')
                </a>
                <button type="submit" form="reopenForm" class="btn btn-outline-danger btn-sm"
                    onclick="return confirm(@js(__('Clear the recorded return and open this requisition again?')))">
                    <i class="fa fa-lock-open"></i> @lang('Reopen')
                </button>
                <form id="reopenForm" action="{{ route('admin.requisition.reopen', $requisition->id) }}" method="POST" class="d-none">@csrf</form>
            @else
                @if ($requisition->approval_status === 'Approved')
                    <a href="{{ route('admin.requisition.return', $requisition->id) }}" class="btn btn-warning btn-sm">
                        <i class="fa fa-undo"></i> @lang('Enter Return')
                    </a>
                @endif
                <a href="{{ route('admin.requisition.edit', $requisition->id) }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-edit"></i> @lang('Edit')
                </a>
            @endif
            <a href="{{ route('admin.requisition.invoice.print', $requisition->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-print"></i> @lang('Requisition Print')
            </a>
            <a href="{{ route('admin.requisition.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-list"></i> @lang('Requisition List')
            </a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">@lang('Requisition Info')</h5>
                    <p>
                        <b>@lang('Requisition No')</b> : {{ $requisition->ruid }}<br>
                        <b>@lang('Date')</b> : {{ $requisition->date }}<br>
                        <b>@lang('Reference Name')</b> : {{ $requisition->media }}<br>
                        <b>@lang('Entry By')</b> : {{ $requisition->entryuser?->name ?? $requisition->employee?->name }}<br>
                        <b>@lang('Return')</b> :
                        @if ($requisition->isClosed())
                            <span class="badge bg-success">@lang('Closed')</span>
                            {{ $requisition->closed_at->format('d-m-Y h:i A') }} — {{ $requisition->closedby?->name }}
                            @if ($requisition->return_note)
                                <br><b>@lang('Return Note')</b> : {{ $requisition->return_note }}
                            @endif
                        @else
                            <span class="badge bg-warning">@lang('Not returned yet')</span>
                        @endif
                    </p>
                </div>
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">@lang('Employee Info')</h5>
                    <p>
                        <b>@lang('Name')</b> : {{ $requisition->employee?->name }}<br>
                        <b>@lang('Designation')</b> : {{ $requisition->employee?->designation }}<br>
                        <b>@lang('Mobile')</b> : {{ $requisition->employee?->mobile }}<br>
                        <b>@lang('Email')</b> : {{ $requisition->employee?->email }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">@lang('Product Detail')</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Product')</th>
                            <th>@lang('Item Note')</th>
                            <th class="text-end">@lang('Taken')</th>
                            <th class="text-end">@lang('Sold')</th>
                            <th class="text-end">@lang('Returned')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requisition->requisitiondetail as $line)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <button type="button" @disabled($requisition->isClosed()) class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.requisitiondetail.destroy', $line->id) }}"><i class="fa fa-trash-alt"></i> @lang('Remove')</button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $line->product?->name }}</td>
                                <td>{{ $line->note }}</td>
                                <td class="text-end">{{ (float) $line->qty }}</td>
                                <td class="text-end">{{ $requisition->isClosed() ? (float) $line->sold_qty : '—' }}</td>
                                <td class="text-end">{{ $requisition->isClosed() ? (float) $line->returned_qty : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th></th>
                            <th colspan="3" class="text-end">@lang('Total')</th>
                            <th class="text-end">{{ (float) $requisition->requisitiondetail->sum('qty') }}</th>
                            <th class="text-end">{{ $requisition->isClosed() ? (float) $requisition->requisitiondetail->sum('sold_qty') : '—' }}</th>
                            <th class="text-end">{{ $requisition->isClosed() ? (float) $requisition->requisitiondetail->sum('returned_qty') : '—' }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    @include('admin.orders.documents.show_extras', [
        'note' => $requisition->note,
        'termSets' => ['Terms & Conditions' => $requisition->terms],
    ])

    <x-destroy-confirmation-modal />
    </div>
@endsection
