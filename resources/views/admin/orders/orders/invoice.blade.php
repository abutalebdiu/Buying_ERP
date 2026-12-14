<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Order - {{ $order->oid }}</title>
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

        .print-footer p,
        .print-footer p span {
            font-size: 11px;
        }


        .dash-div {
            border-bottom: 1px dashed #000;
            margin-top: 10px;
            padding: 5px;
        }

        .print-footer p span {
            font-weight: bold;
            color: rgb(0, 71, 224);
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="print-header">
            <div class="header-left">

            </div>
            <div class="header-right">
                <h3><span>Tetra</span>Technology Ltd.</h3>
                <h4>MNS Corporation</h4>
            </div>
        </div>
        <div class="customer-info">
            <table border="1">
                <tbody>
                    <tr>
                        <th colspan="2">Order Invoice</th>
                    </tr>
                    <tr>
                        <td style="text-align: left;padding:5px 10px;width:50%">
                            <span style="border-bottom:1px solid #000;font-style:italic">To</span> <br>
                            <h4>{{ $order->customer?->name }}</h4>
                            <p><small>{{ $order->customer?->address }}</small></p>
                        </td>
                        <td style="text-align: right;padding:5px 10px">
                            <p>INVOICE# TTL-DGL- 24121</p>
                            <p>DATE: {{ Date('d M Y', strtotime($order->date)) }}</p>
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
                            <td>0{{ $loop->iteration }}</td>
                            <td>{{ optional($odetail->product)->name }}</td>
                            <td>{{ $odetail->qty }}</td>
                            <td>Tk. {{ number_format($odetail->price, 2) }}</td>
                            <td style="text-align: right;padding-right:30px">Tk. {{ number_format($odetail->amount, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align: right">Invoice / Net payment(Excluding AIT & VAT)</td>
                        <td style="text-align: right;padding-right:30px">Tk.
                            {{ number_format($order->orderdetail->sum('amount'), 2) }}</td>
                    </tr>

                    <tr>
                        <th colspan="4">Discount</th>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format($order->discount, 2) }}
                        </td>
                    </tr>
                    <tr>
                        <th colspan="4">VAT</th>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format($order->vat, 2) }}</td>
                    </tr>
                    <tr>
                        <th colspan="4">Grand Total</th>
                        <td style="text-align: right;padding-right:30px">Tk. {{ number_format($order->totalamount, 2) }}
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5">IN WORDS: {{ \App\Lib\TakaInWords::of($order->totalamount) }}</td>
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
                        <td>AIT & VAT</td>
                        <td>Buyer will pay AIT & VAT according the rules if necessary.</td>
                    </tr>
                    <tr>
                        <td>Delivery</td>
                        <td>After payment confirmation</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="print-footer">
            <div class="dash-div"></div>
            <p><span>Head Office:</span> House# 7 (2-A),Road# 14/C, Sector# 4, Uttara, Dhaka-1230, Bangladesh. Tel: +88
                02 48961697, Cell: 01622225533,01716848937</p>
            <p><span>Chittagong Office:</span> South Khulshi, Zakir Hosen Society, House# 19, Groud Floor, Road# 3,
                Chittagong, Cell: +8801622225522</p>
            <p>www.tetramns.com</p>
            <p><span>Sri Lanka Office:</span> LDM Technology (pvt) Ltd, 228/2 Athurugiria Road, Malapalla, Kottawa
                Colombo, Sri Lanka, Cell: +94766015454</p>
        </div>
    </div>
</body>

</html>
