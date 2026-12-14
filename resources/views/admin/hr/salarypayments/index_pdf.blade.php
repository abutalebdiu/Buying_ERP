<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Salary Payment List</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            text-align: center;
            font-size: 12px;
        }

        .print-area {
            margin: 20pt 30pt;
        }

        .print-header {
            text-align: center;
            margin-bottom: 10pt;
        }

        .page-title {
            text-align: center;
            margin-bottom: 5pt;
            border-bottom: 1px solid #000;
        }

        p {
            font-size: 12px;
        }
    </style>
</head>

<body>
    <div class="print-area">
        <div class="print-header">
            <h4>{{ $general->site_name }}</h4>
            <p>{{ $general->address }}</p>
            <p>Phone : {{ $general->phone }}</p>
        </div>
        <div class="page-title">
            <h5>Salary Payment List</h5>
        </div>
        <div class="page-date">
            <p style="text-align: right">Date: {{ Date('d-m-Y') }}</p>
        </div>
        <div class="page-body">
            <table border="1">
                <thead>
                    <tr>
                        <th>@lang('SL')</th>
                        <th>@lang('Employee')</th>
                        <th>@lang('Month')</th>
                        <th>@lang('Payment Method')</th>
                        <th>@lang('Account')</th>
                        <th>@lang('Amount')</th>
                        <th>@lang('Status')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($histories as $item)
                        <tr>
                            <td> {{ $loop->iteration }} </td>

                            <td> {{ optional($item->employee)->name }} </td>
                            <td> {{ optional($item->salarygenerate->month)->name }} -
                                {{ optional($item->salarygenerate->year)->name }} </td>
                            <td> {{ optional($item->paymentmethod)->name }} </td>
                            <td> {{ optional($item->account)->title }} </td>
                            <td> {{ number_format($item->amount) }}</td>

                            <td> <span
                                    class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted" colspan="100%">No Data Found</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4"></th>
                        <th>Total</th>
                        <td>{{ number_format($histories->sum('amount')) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table><!-- table end -->
        </div>
        <div class="page-footer" style="text-align:center;margin-top:40pt">
            <div class="signature" style="float: left;width:33%">
                <p><span style="border-top:1px solid #000;padding:5px 10px;">Prepared By</span></p>
            </div>
            <div class="signature" style="float: left;width:33%">
                <p><span style="border-top:1px solid #000;padding:5px 10px;">Accountant</span></p>
            </div>
            <div class="signature" style="float: left;width:33%">
                <p><span style="border-top:1px solid #000;padding:5px 10px;">Managing Director</span></p>
            </div>
        </div>
    </div>

    @include("report.inc.printed_by")
</body>

</html>
