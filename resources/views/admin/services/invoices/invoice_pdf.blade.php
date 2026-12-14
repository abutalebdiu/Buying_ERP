<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Yearly Service Contract - {{ $serviceinvoice->invoice_no }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            font-size: 11pt;
        }

        .wrapper {
            margin: 20pt 40pt;
        }

        .print-header h4 {
            text-align: ;
            margin-bottom: 10pt;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .customer-info {
            margin-bottom: 30px;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="print-header">
            <h4>{{ $general->site_name }}</h4>
        </div>
        <div class="customer-info">
            <table border="1">
                <tbody>
                    <tr>
                        <th colspan="2">Invoice For</th>
                    </tr>
                    <tr>
                        <th colspan="2">Yearly Service Contract - {{ $serviceinvoice->month?->name }}-{{ $serviceinvoice->year?->name }}</th>
                    </tr>
                    <tr>
                        <td style="text-align: left;padding:5px 10px;width:50%">
                            <span style="border-bottom:1px solid #000;font-style:italic">To</span> <br>
                            <h4>{{ $serviceinvoice->customer?->name }}</h4>
                            <p><small>{{ $serviceinvoice->customer?->address }}</small></p>
                        </td>
                        <td style="text-align: right;padding:5px 10px">
                            <p>INVOICE# TTL-DGL- {{ $serviceinvoice->invoice_no }}</p>
                            <p>DATE: {{ Date('d-M-Y', strtotime($serviceinvoice->created_at)) }}</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="product-detail">
            <table border="1">
                <thead>
                    <tr style="text-align: center">                        
                        <th>Description Of Item</th>
                        <th>Month</th>
                        <th>Unit Price BDT</th>
                        <th>Total Price BDT</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="text-align:center">
                        <td>{{ $serviceinvoice->note }}</td>
                        <td>{{ $serviceinvoice->month?->name }}-{{ $serviceinvoice->year?->name }}</td>
                         
                        <td>Tk. {{ number_format($serviceinvoice->amount, 2) }}</td>
                        <td>Tk. {{ number_format($serviceinvoice->amount, 2) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align: center">Total BDT (Excluding VAT & TAX)</td>
                        <td style="text-align: center;padding-right:30px">Tk.
                            {{ number_format($serviceinvoice->amount, 2) }}</td>
                    </tr>
                    <tr>
                        <th colspan="4">In Words: {{ \App\Lib\TakaInWords::of($serviceinvoice->amount) }}</th>
                    </tr>
                    

                </tfoot>
            </table>
        </div>
        <div class="payment-terms" style="margin-top:30px">
            <table border="1">
                <tbody>
                    <tr>
                        <th colspan="2" style="text-align: left">PAYMENT TERMS & CONDITIONS</th>
                    </tr>
                    <tr>
                        <td>Payment</td>
                        <td>Cash or A/C Payee Chaque in favor of “Tetra Technology Ltd.”</td>
                    </tr>
                    <tr>
                        <td>Vat & Tax</td>
                        <td>Excluding VAT & TAX, Client will Pay VAT & TAX (if necessary).</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="page-footer" style="margin-top:200pt">
            <div class="signature" style="float: left;width:39%">
                <p  style="border-top:1px dotted #000;padding:5px 10px;">Authorized Signature for & On Behalf of Tetra Technology Ltd.</p>
            </div>
            <div class="signature" style="float: left;width:36%"></div>
            <div class="signature" style="float: left;width:25%">
                <p><span style="border-top:1px dotted #000;padding:5px 0;">Received By</span></p>
                <p>Signature with stamp</p>
            </div>
        </div>
    </div>
</body>

</html>
