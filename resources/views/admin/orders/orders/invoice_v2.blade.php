@extends('admin.orders.invoice_app_v2')
@section('content')
    <div class="customer-info">
        <p style="text-align: center;font-size:35px"><span
                style="border-bottom: 2px solid rgb(73, 180, 230);color:rgb(73, 180, 230);"> INVOICE </span></p>
        <table border="1">
            <tbody>
                <tr>
                    <td style="text-align: left;padding:5px 10px;width:50%">
                        <span style="border-bottom:1px solid #000;font-style:italic;font-size:20px">To</span> <br>
                        <h1 style="margin: 0;padding:0">{{ $order->customer?->company_name ?: $order->customer?->name }}</h1>
                        <p style="margin: 0;padding:0"><small>{{ $order->customer?->address }}</small></p>
                    </td>
                    <td style="text-align: right;padding:5px 10px">
                        <p style="margin: 0;padding:0">INVOICE# {{ $order->invoice_no ?: $order->oid }}</p>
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
                    <th>ITEMS/Products</th>
                    <th>QTY</th>
                    <th>Unit Price</th>
                    <th>Total Price BDT</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->orderdetail as $odetail)
                    <tr style="text-align: center">
                        <td>{{ str_pad($loop->iteration, 2, "0", STR_PAD_LEFT) }}</td>
                        <td>{{ optional($odetail->product)->name }}
                            @if ($odetail->remarks)
                                <br><small style="color:#555">{!! nl2br(e($odetail->remarks)) !!}</small>
                            @endif
                        </td>
                        <td>{{ $odetail->qty }}</td>
                        <td>Tk. {{ number_format($odetail->price, 2) }}</td>
                        <td style="text-align: right;padding-right:30px">Tk.
                            {{ number_format($odetail->amount, 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align: right;padding-right:10px">Sub Total</td>
                    <td style="text-align: right;padding-right:30px">Tk. {{ number_format($order->orderdetail->sum('amount'), 2) }}</td>
                </tr>
                @if ($order->discount_amount > 0)
                    <tr>
                        <th colspan="4" style="text-align: right;padding-right:10px">Discount{{ $order->discount_type == 'Percentage' ? ' (' . (float) $order->discount . '%)' : '' }}</th>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format($order->discount_amount, 2) }}</td>
                    </tr>
                @endif
                @if ($order->ait_amount > 0)
                    <tr>
                        <th colspan="4" style="text-align: right;padding-right:10px">AIT{{ $order->ait_type == 'Percentage' ? ' (' . (float) $order->ait . '%)' : '' }}</th>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format($order->ait_amount, 2) }}</td>
                    </tr>
                @endif
                @if ($order->vat_amount > 0)
                    <tr>
                        <th colspan="4" style="text-align: right;padding-right:10px">VAT{{ $order->vat_type == 'Percentage' ? ' (' . (float) $order->vat . '%)' : '' }}</th>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format($order->vat_amount, 2) }}</td>
                    </tr>
                @endif
                <tr>
                    <th colspan="4" style="text-align: right;padding-right:10px">Grand Total</th>
                    <td style="text-align: right;padding-right:30px">Tk. {{ number_format($order->totalamount, 2) }}</td>
                </tr>
                <tr>
                    <td colspan="5">IN WORDS: {{ \App\Lib\TakaInWords::of($order->totalamount) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @include('admin.orders.documents.pdf_footer_blocks', ['note' => $order->note, 'terms' => $order->terms])
    <div class="signature-detail">
        <table style="margin-top:60px">
            <tr>
                <td>
                    <p style="text-align: center">
                        <span style="width: 100%;border-top:1px dotted #000;padding:5px 30px">Authorized Signature & On
                            Behalf of</span> <br>
                        <span
                            style="width: 100%;padding:5px 30px;text-transform:uppercase">{{ $general->site_name }}</span>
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
