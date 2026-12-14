@extends('admin.orders.invoice_app_v2')
@section('content')
    <div class="customer-info">
        <p style="text-align: center;font-size:30px"><span
                style="border-bottom: 2px solid rgb(73, 180, 230);color:rgb(73, 180, 230);"> PURCHASE </span></p>
        <table border="1">
            <tbody>
                <tr>
                    <td style="text-align: left;padding:5px 10px;width:50%">
                        <span style="border-bottom:1px solid #000;font-style:italic">Supplier</span> <br>
                        <h3 style="margin: 0;padding:0">{{ $purchase->supplier?->company_name ?: $purchase->supplier?->name }}</h3>
                        <p style="margin: 0;padding:0"><small>{{ $purchase->supplier?->mobile }}</small></p>
                    </td>
                    <td style="text-align: right;padding:5px 10px">
                        <p style="margin: 0;padding:0">PURCHASE# {{ $purchase->pid }}</p>
                        <p style="margin: 0;padding:0">DATE: {{ Date('d M Y', strtotime($purchase->date)) }}</p>
                        <p style="margin: 0;padding:0">SUPPLIER INVOICE: {{ $purchase->reference_invoice_no }}</p>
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
                @foreach ($purchase->purchasedetail as $line)
                    <tr style="text-align: center">
                        <td>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $line->product?->name }}
                            @if ($line->note)
                                <br><small style="color:#555">{!! nl2br(e($line->note)) !!}</small>
                            @endif
                        </td>
                        <td>{{ (float) $line->qty }}</td>
                        <td>Tk. {{ number_format((float) $line->price, 2) }}</td>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format((float) $line->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align: right;padding-right:10px">Sub Total</td>
                    <td style="text-align: right;padding-right:30px">Tk. {{ number_format((float) $purchase->sub_total, 2) }}</td>
                </tr>
                @foreach (['discount' => 'Discount', 'ait' => 'AIT', 'vat' => 'VAT', 'transport_cost' => 'Transport Cost'] as $key => $label)
                    @if ($purchase->$key > 0)
                        <tr>
                            <th colspan="4" style="text-align: right;padding-right:10px">{{ $label }}</th>
                            <td style="text-align: right;padding-right:30px">Tk. {{ number_format((float) $purchase->$key, 2) }}</td>
                        </tr>
                    @endif
                @endforeach
                <tr>
                    <th colspan="4" style="text-align: right;padding-right:10px">Grand Total</th>
                    <td style="text-align: right;padding-right:30px">Tk. {{ number_format((float) $purchase->totalamount, 2) }}</td>
                </tr>
                <tr>
                    <td colspan="5">IN WORDS: {{ \App\Lib\TakaInWords::of($purchase->totalamount) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @include('admin.orders.documents.pdf_footer_blocks', ['note' => $purchase->note, 'terms' => $purchase->terms])

    <div class="signature-detail">
        <table style="margin-top:60px">
            <tr>
                <td>
                    <p style="text-align: center">
                        <span style="width: 100%;border-top:1px dotted #000;padding:5px 30px">Authorized Signature</span> <br>
                        <span style="width: 100%;padding:5px 30px;text-transform:uppercase">{{ $general->site_name }}</span>
                    </p>
                </td>
                <td>
                    <p style="text-align: center">
                        <span style="width: 100%;border-top:1px dotted #000;padding:5px 30px">Supplier</span> <br>
                        <span style="width: 100%;padding:5px 30px">Name & Title with Seal</span>
                    </p>
                </td>
            </tr>
        </table>
    </div>
@endsection
