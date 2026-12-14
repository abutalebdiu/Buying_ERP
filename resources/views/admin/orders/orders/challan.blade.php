@extends('admin.orders.invoice_app_v2')
@section('content')
    <div class="customer-info">
        <p style="text-align: center;font-size:35px"><span
                style="border-bottom: 2px solid rgb(73, 180, 230);color:rgb(73, 180, 230);"> CHALLAN</span></p>
        <table border="1">
            <tbody>
                <tr>
                    <td style="text-align: left;padding:5px 10px;width:50%">
                        <span style="border-bottom:1px solid #000;font-style:italic;font-size:20px">To</span> <br>
                        <h4 style="margin: 0;padding:0">{{ $order->customer?->company_name ?: $order->customer?->name }}</h4>
                        <p style="margin: 0;padding:0"><small>{{ $order->customer?->address }}</small></p>
                    </td>
                    <td style="text-align: right;padding:5px 10px">
                        <p style="margin: 0;padding:0">Challan: {{ $order->invoice_no ?: $order->oid }}</p>
                        <p style="margin: 0;padding:0">DATE: {{ Date('d M Y', strtotime($order->date)) }}</p>
                        <p style="margin: 0;padding:0">PO No: {{ $order->po_number }}</p>
                        <p style="margin: 0;padding:0">PO DATE: {{ $order->po_date ? Date('d M Y', strtotime($order->po_date)) : '' }}</p>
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
                    <th>Description Of Item</th>
                    <th>Origin</th>
                    <th>QTY</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->orderdetail as $odetail)
                    <tr style="text-align: center">
                        <td>{{ str_pad($loop->iteration, 2, "0", STR_PAD_LEFT) }}</td>
                        <td>{{ optional($odetail->product)->name }}</td>
                        <td>{{ $odetail->product?->country?->name }}</td>
                        <td>{{ $odetail->qty }}</td>
                        <td>{!! nl2br(e($odetail->remarks)) !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include('admin.orders.documents.pdf_footer_blocks', ['note' => $order->note, 'terms' => $order->challan_terms])

    <div class="signature-detail">
        <table style="margin-top:90px">
            <tr>
                <td>
                    <p style="text-align: center">
                        <span style="width: 100%;border-top:1px dotted #000;padding:5px 30px">Authorized Signature & On
                            Behalf of</span> <br>
                        <span style="width: 100%;padding:5px 30px;text-transform:uppercase">{{ $general->site_name }}</span>
                    </p>
                </td>
                <td>
                    <p style="text-align: center">
                        <span style="width: 100%;border-top:1px dotted #000;padding:5px 30px">Received By customer</span>
                        <br>
                        <span style="width: 100%;padding:5px 30px">Name & Title with Seal</span>
                    </p>
                </td>
            </tr>
        </table>
    </div>
@endsection
