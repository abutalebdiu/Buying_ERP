@extends('admin.orders.invoice_app_v2')
@section('content')
    <div class="customer-info">
        <table border="1">
            <tbody>
                <tr>
                    <th colspan="2" style="text-transform: uppercase">Quotation</th>
                </tr>
                <tr>
                    <td style="text-align: left;padding:5px 10px;width:50%">
                        <span style="border-bottom:1px solid #000;font-style:italic">To</span> <br>
                        <h4>{{ $quotation->customer?->company_name ?: $quotation->customer?->name }}</h4>
                        @if ($quotation->customer?->company_name && $quotation->customer?->name)
                            <p><small>Attn: {{ $quotation->customer->name }}</small></p>
                        @endif
                        <p><small>{{ $quotation->customer?->address }}</small></p>
                    </td>
                    <td style="text-align: right;padding:5px 10px">
                        <p>INVOICE# TTL-{{ $quotation->customer?->short_company_name }}- {{ $quotation->qid }}</p>
                        <p>DATE: {{ Date('d M Y', strtotime($quotation->date)) }}</p>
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
                @foreach ($quotation->quotationdetail as $odetail)
                    <tr style="text-align: center">
                        <td>{{ str_pad($loop->iteration, 2, "0", STR_PAD_LEFT) }}</td>
                        <td>{{ optional($odetail->product)->name }}
                            @if ($odetail->note)
                                <br><small style="color:#555">{!! nl2br(e($odetail->note)) !!}</small>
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
                    <td style="text-align: right;padding-right:30px">Tk. {{ number_format($quotation->quotationdetail->sum('amount'), 2) }}</td>
                </tr>
                @if ($quotation->discount_amount > 0)
                    <tr>
                        <th colspan="4" style="text-align: right;padding-right:10px">Discount{{ $quotation->discount_type == 'Percentage' ? ' (' . (float) $quotation->discount . '%)' : '' }}</th>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format($quotation->discount_amount, 2) }}</td>
                    </tr>
                @endif
                @if ($quotation->ait_amount > 0)
                    <tr>
                        <th colspan="4" style="text-align: right;padding-right:10px">AIT{{ $quotation->ait_type == 'Percentage' ? ' (' . (float) $quotation->ait . '%)' : '' }}</th>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format($quotation->ait_amount, 2) }}</td>
                    </tr>
                @endif
                @if ($quotation->vat_amount > 0)
                    <tr>
                        <th colspan="4" style="text-align: right;padding-right:10px">VAT{{ $quotation->vat_type == 'Percentage' ? ' (' . (float) $quotation->vat . '%)' : '' }}</th>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format($quotation->vat_amount, 2) }}</td>
                    </tr>
                @endif
                <tr>
                    <th colspan="4" style="text-align: right;padding-right:10px">Grand Total</th>
                    <td style="text-align: right;padding-right:30px">Tk. {{ number_format($quotation->totalamount, 2) }}</td>
                </tr>
                <tr>
                    <td colspan="5">IN WORDS: {{ \App\Lib\TakaInWords::of($quotation->totalamount) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @include('admin.orders.documents.pdf_footer_blocks', ['note' => $quotation->note, 'terms' => $quotation->terms])
@endsection
