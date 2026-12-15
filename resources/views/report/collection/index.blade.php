@extends('admin.layouts.app', ['title' => 'Sales Collection Report'])
@section('panel')
    @include('report.inc.toolbar', [
        'title' => 'Sales Collection Report',
        'icon' => 'bi-cash-coin',
        'note' => __('Per invoice: billed, received, withheld or adjusted, and still due.'),
    ])

    @include('report.inc.orders_not_sales')

    <div class="card">
        <div class="card-body">
            <p class="small text-muted mb-2">
                @lang('Per invoice: billed, received, withheld or adjusted, and still due. Dates are invoice dates; leave them empty for all.')
            </p>
            <x-ajax-table :url="route('admin.reports.collection')" id="collectionTable" exports date-range
                          placeholder="Invoice, OID, PO or customer">
                <div class="col">
                    <select name="customer_id" class="form-select select2" aria-label="@lang('Customer')">
                        <option value="">@lang('All Customers')</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) request('customer_id') === (string) $customer->id)>
                                {{ $customer->company_name ?: $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select name="status" class="form-select" aria-label="@lang('Status')">
                        @foreach (['' => 'All Status', 'Due' => 'Has Due', 'Unpaid' => 'Unpaid', 'Partial' => 'Partial', 'Paid' => 'Paid', 'Challan' => 'Tax Challan Pending'] as $value => $text)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ __($text) }}</option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>
@endsection

@include('components.select2')
