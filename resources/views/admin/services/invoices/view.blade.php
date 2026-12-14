@extends('admin.layouts.app', ['title' => 'Service Invoice List'])
@section('panel')
    <!--breadcrumb-->
    <div class="page-breadcrumb d-flex align-items-center mb-2 border-bottom pb-2">
        <div>
            <h6 class="m-0">Service Invoice List</h6>
        </div>
        <div class="ms-auto">
            <a href="{{ route('admin.serviceinvoice.create') }}" type="button" class="btn btn-primary btn-sm"> <i
                    class="bi bi-plus-circle"></i> Make Invoice </a>

            <a href="{{ route('admin.serviceinvoice.create') }}?type=onecall" type="button" class="btn btn-info btn-sm"> <i
                    class="bi bi-plus-circle"></i> Make One Call Invoice </a>
        </div>
    </div>
    <!--breadcrumb-->

    @if ($waiting)
        <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center">
            <i class="bi bi-hourglass-split"></i>
            <span>
                {{ $waiting }} @lang('employee bill(s) are waiting for review. Nothing is billed until you approve.')
            </span>
            <a href="{{ route('admin.serviceinvoice.index', ['approval_status' => 'Pending']) }}"
               class="btn btn-sm btn-warning ms-auto">@lang('Show them')</a>
        </div>
    @endif

    <div class="row g-3 mb-3">
        @foreach ([['Billed', $totalAmount, 'primary'], ['Still due', $totalDue, 'danger']] as [$label, $value, $tone])
            <div class="col-6 col-md-3">
                <div class="card border-{{ $tone }}">
                    <div class="card-body py-2">
                        <div class="text-muted small">{{ __($label) }}</div>
                        <div class="fs-5 fw-semibold">{{ number_format((float) $value, 2) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <x-ajax-table :url="route('admin.serviceinvoice.index')" id="serviceInvoiceTable" exports date-range
                          placeholder="Invoice no, customer or note">
                <div class="col">
                    <select name="approval_status" class="form-control" aria-label="@lang('Approval status')">
                        <option value="">@lang('Any approval status')</option>
                        @foreach (['Pending', 'Approved', 'Rejected'] as $option)
                            <option value="{{ $option }}" @selected(request('approval_status') === $option)>
                                {{ __($option) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
