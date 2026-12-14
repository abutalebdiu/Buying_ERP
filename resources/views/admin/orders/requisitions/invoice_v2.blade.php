@extends('admin.orders.invoice_app_v2')
@section('content')
    <div class="customer-info">
        <table border="1">
            <tbody>
                <tr>
                    <th colspan="2" style="text-transform: uppercase">Requisition</th>
                </tr>
                <tr>
                    <td style="text-align: left;padding:5px 10px;width:50%">
                        <span style="border-bottom:1px solid #000;font-style:italic">Information</span> <br>
                        <h4>Name: {{ $requisition->employee?->name }}</h4>
                        <p>Designation:{{ $requisition->employee?->designation }}</p>
                    </td>
                    <td style="text-align: right;padding:5px 10px">
                        <p>REQUISITION# {{ $requisition->ruid }}</p>
                        <p>DATE: {{ Date('d M Y', strtotime($requisition->date)) }}</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="product-detail">
        <table border="1">
            <thead>
                <tr style="text-align: center">
                    <th>SL NO</th>
                    <th>ITEMS/Products</th>
                    <th>REMARKS</th>
                    <th>TAKEN</th>
                    <th>SOLD</th>
                    <th>RETURNED</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($requisition->requisitiondetail as $odetail)
                    <tr style="text-align: center">
                        <td>{{ str_pad($loop->iteration, 2, "0", STR_PAD_LEFT) }}</td>
                        <td>{{ optional($odetail->product)->name }}</td>
                        <td>{!! nl2br(e($odetail->note)) !!}</td>
                        <td>{{ (float) $odetail->qty }}</td>
                        <td style="width:70px">{{ $requisition->isClosed() ? (float) $odetail->sold_qty : '' }}</td>
                        <td style="width:70px">{{ $requisition->isClosed() ? (float) $odetail->returned_qty : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include('admin.orders.documents.pdf_footer_blocks', ['note' => $requisition->note, 'terms' => $requisition->terms])
@endsection
