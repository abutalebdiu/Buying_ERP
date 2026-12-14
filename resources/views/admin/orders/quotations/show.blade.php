@extends('admin.layouts.app', ['title' => 'Quotation Detail'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.orders.documents.approval', ['record' => $quotation, 'route' => 'admin.quotation'])

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Quotation Detail') — {{ $quotation->qid }}</h5></div></div>
            @if ($quotation->approval_status === 'Approved')
                <a href="{{ route('admin.order.create', ['quotation_id' => $quotation->id]) }}" class="btn btn-success btn-sm"
                    @if ($quotation->orders->isNotEmpty())
                        onclick="return confirm(@js(__('An order was already created from this quotation. Create another one?')))"
                    @endif>
                    <i class="fa fa-cart-plus"></i>
                    {{ $quotation->orders->isEmpty() ? __('Create Order') : __('Create Another Order') }}
                </a>
            @endif
            <a href="{{ route('admin.quotation.edit', $quotation->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-edit"></i> @lang('Edit')
            </a>
            <a href="{{ route('admin.quotation.invoice.print', $quotation->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-print"></i> @lang('Quotation Print')
            </a>
            <a href="{{ route('admin.quotation.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-list"></i> @lang('Quotation List')
            </a>
        </div>
        <div class="card-body">
            @if ($quotation->orders->isNotEmpty())
                <div class="alert alert-success">
                    @lang('Order created from this quotation'):
                    @foreach ($quotation->orders as $made)
                        <a href="{{ route('admin.order.show', $made->id) }}" class="alert-link">{{ $made->invoice_no ?: $made->oid }}</a>
                        ({{ number_format($made->totalamount, 2) }}){{ $loop->last ? '' : ',' }}
                    @endforeach
                </div>
            @endif
            <div class="row">
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">@lang('Quotation Info')</h5>
                    <p>
                        <b>@lang('Quotation No')</b> : {{ $quotation->qid }}<br>
                        <b>@lang('Date')</b> : {{ $quotation->date }}<br>
                        <b>@lang('Reference Name')</b> : {{ $quotation->media }}<br>
                        <b>@lang('Entry By')</b> : {{ $quotation->entryuser?->name ?? $quotation->employee?->name }}<br>
                        <b>@lang('Total Amount')</b> : {{ number_format($quotation->totalamount, 2) }}
                    </p>
                </div>
                <div class="col-12 col-md-6">
                    <h5 class="border-bottom">@lang('Customer Info')</h5>
                    <p>
                        <b>@lang('Company Name')</b> : {{ $quotation->customer?->company_name }}<br>
                        <b>@lang('Name')</b> : {{ $quotation->customer?->name }}<br>
                        <b>@lang('Mobile')</b> : {{ $quotation->customer?->mobile }}<br>
                        <b>@lang('Email')</b> : {{ $quotation->customer?->email }}<br>
                        <b>@lang('Address')</b> : {{ $quotation->customer?->address }}
                    </p>
                    @if ($customerDue !== null)
                        <table class="table table-bordered table-sm mb-1">
                            <tr>
                                <th>@lang('Previous Due') <small class="text-muted">(@lang('when quoted'))</small></th>
                                <td class="text-end">{{ $quotation->previous_due === null ? '—' : number_format($quotation->previous_due, 2) }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Total Due') <small class="text-muted">(@lang('with this quotation'))</small></th>
                                <td class="text-end fw-bold">{{ $quotation->total_due === null ? '—' : number_format($quotation->total_due, 2) }}</td>
                            </tr>
                            <tr>
                                <th>{{ $customerDue < 0 ? __('Customer Credit') : __('Balance Today') }}</th>
                                <td class="text-end">{{ number_format(abs($customerDue), 2) }}</td>
                            </tr>
                        </table>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">@lang('For this screen only. Not printed on any document.')</small>
                            <a href="{{ route('admin.customers.statement', $quotation->customer_id) }}" class="btn btn-sm btn-outline-secondary">
                                @lang('Statement')
                            </a>
                        </div>
                    @endif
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
                            <th class="text-end">@lang('Purchase Price')</th>
                            <th class="text-end">@lang('Purchase Total')</th>
                            <th class="text-end">@lang('Price')</th>
                            <th class="text-end">@lang('QTY')</th>
                            <th class="text-end">@lang('Amount')</th>
                            <th class="text-end">@lang('Profit')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($quotation->quotationdetail as $line)
                            @php $cost = (float) $line->purchase_price * (float) $line->qty; @endphp
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.quotationdetail.destroy', $line->id) }}"><i class="fa fa-trash-alt"></i> @lang('Remove')</button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    {{ $line->product?->name }}
                                    @if ($line->note)
                                        <small class="d-block text-muted">{{ $line->note }}</small>
                                    @endif
                                </td>
                                <td class="text-end">{{ number_format((float) $line->purchase_price, 2) }}</td>
                                <td class="text-end">{{ number_format($cost, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $line->price, 2) }}</td>
                                <td class="text-end">{{ (float) $line->qty }}</td>
                                <td class="text-end">{{ number_format((float) $line->amount, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $line->amount - $cost, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th></th>
                            <th colspan="6" class="text-end">@lang('Sub Total')</th>
                            <th class="text-end">{{ number_format($quotation->sub_total, 2) }}</th>
                            <th></th>
                        </tr>
                        @foreach (['discount' => ['Discount', '−'], 'ait' => ['AIT', '+'], 'vat' => ['VAT', '+']] as $key => [$label, $sign])
                            <tr>
                                <td></td>
                                <th colspan="6" class="text-end">
                                    {{ __($label) }}
                                    ({{ (float) $quotation->$key }}{{ $quotation->{$key . '_type'} === 'Percentage' ? '%' : ' Tk' }})
                                </th>
                                <td class="text-end">{{ $sign }} {{ number_format((float) $quotation->{$key . '_amount'}, 2) }}</td>
                                <td></td>
                            </tr>
                        @endforeach
                        <tr>
                            <th></th>
                            <th colspan="6" class="text-end">@lang('Grand Total')</th>
                            <th class="text-end">{{ number_format($quotation->totalamount, 2) }}</th>
                            <th></th>
                        </tr>
                        <tr>
                            <td></td>
                            <th colspan="2">@lang('In Words')</th>
                            <td colspan="6">{{ \App\Lib\TakaInWords::of($quotation->totalamount) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    @include('admin.orders.documents.show_extras', [
        'note' => $quotation->note,
        'termSets' => ['Terms & Conditions' => $quotation->terms],
    ])

    <x-destroy-confirmation-modal />
    </div>
@endsection
