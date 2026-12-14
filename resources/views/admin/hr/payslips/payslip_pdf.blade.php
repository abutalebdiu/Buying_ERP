<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Payslip</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }

        /* Two slips to a page, each on its own half — the standard cut-in-half
           payslip. page-break-after on every second slip keeps that regular. */
        .slip {
            border: 1px solid #333;
            padding: 12pt;
            margin: 0 0 14pt 0;
            height: 355pt;
        }

        .slip.break { page-break-after: always; margin-bottom: 0; }

        .head { text-align: center; border-bottom: 1px solid #333; padding-bottom: 6pt; margin-bottom: 8pt; }
        .head .company { font-size: 15px; font-weight: bold; }
        .head .address { font-size: 10px; color: #444; }
        .head .title { font-size: 12px; font-weight: bold; margin-top: 4pt; text-transform: uppercase; letter-spacing: 1px; }

        table { border-collapse: collapse; width: 100%; }

        .meta td { padding: 2pt 4pt; font-size: 10.5px; vertical-align: top; }
        .meta .label { color: #555; width: 68pt; }

        .money { margin-top: 8pt; }
        .money th, .money td { border: 1px solid #999; padding: 3pt 5pt; font-size: 10.5px; }
        .money th { background: #f0f0f0; text-align: left; }
        .money td.num { text-align: right; }
        .money tr.total td { font-weight: bold; background: #f7f7f7; }
        .money tr.net td { font-weight: bold; background: #e9e9e9; font-size: 12px; }

        .cols { width: 100%; }
        .cols td { vertical-align: top; width: 50%; }
        .cols td.left { padding-right: 5pt; }
        .cols td.right { padding-left: 5pt; }

        .sign { margin-top: 22pt; }
        .sign td { font-size: 10px; text-align: center; padding-top: 4pt; }
        .sign .line { border-top: 1px solid #333; width: 110pt; margin: 0 auto; padding-top: 3pt; }
    </style>
</head>

<body>
@foreach ($salaries as $salary)
    @php
        // Earnings and deductions, named once so the two columns and the totals
        // cannot drift apart.
        $earnings = [
            'Basic Salary' => (float) $salary->salary_amount,
            'Bonus'        => (float) $salary->bonus_amount,
            'Arrear'       => (float) $salary->arrear_amount,
            'Overtime'     => (float) $salary->overtime_amount,
        ];

        $deductions = [
            'Advance Salary'  => (float) $salary->advance_salary_amount,
            'Loan Instalment' => (float) $salary->loan_amount,
            'Fine'            => (float) $salary->fine_amount,
            'Provident Fund'  => (float) $salary->pf_amount,
        ];

        $grossTotal     = array_sum($earnings);
        $deductionTotal = array_sum($deductions);
        // The stored figure is what was actually paid; the columns above explain
        // it. If payroll was edited by hand the two can differ, and the stored
        // one is the truth — so it is shown, not recomputed.
        $net = (float) $salary->payable_amount;
    @endphp

    <div class="slip {{ $loop->iteration % 2 === 0 && ! $loop->last ? 'break' : '' }}">
        <div class="head">
            <div class="company">{{ gs('site_name') }}</div>
            <div class="address">{{ gs('address') ?: '' }}</div>
            <div class="title">
                @lang('Payslip') — {{ optional($salary->month)->name }} {{ optional($salary->year)->name }}
            </div>
        </div>

        <table class="meta">
            <tr>
                <td class="label">@lang('Employee')</td>
                <td><strong>{{ optional($salary->employee)->name }}</strong></td>
                <td class="label">@lang('Employee ID')</td>
                <td>{{ optional($salary->employee)->emp_id }}</td>
            </tr>
            <tr>
                <td class="label">@lang('Designation')</td>
                <td>{{ optional($salary->employee)->designation ?: '—' }}</td>
                <td class="label">@lang('Department')</td>
                <td>{{ optional(optional($salary->employee)->department)->name ?: '—' }}</td>
            </tr>
            <tr>
                <td class="label">@lang('Join Date')</td>
                <td>{{ optional($salary->employee)->joindate ?: '—' }}</td>
                <td class="label">@lang('Status')</td>
                <td>{{ $salary->status }}</td>
            </tr>
        </table>

        <table class="cols money">
            <tr>
                <td class="left">
                    <table class="money">
                        <thead>
                            <tr>
                                <th>@lang('Earnings')</th>
                                <th style="text-align: right; width: 70pt">@lang('Amount')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($earnings as $label => $amount)
                                <tr>
                                    <td>@lang($label)</td>
                                    <td class="num">{{ number_format($amount, 2) }}</td>
                                </tr>
                            @endforeach
                            <tr class="total">
                                <td>@lang('Gross')</td>
                                <td class="num">{{ number_format($grossTotal, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>

                <td class="right">
                    <table class="money">
                        <thead>
                            <tr>
                                <th>@lang('Deductions')</th>
                                <th style="text-align: right; width: 70pt">@lang('Amount')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deductions as $label => $amount)
                                <tr>
                                    <td>@lang($label)</td>
                                    <td class="num">{{ number_format($amount, 2) }}</td>
                                </tr>
                            @endforeach
                            <tr class="total">
                                <td>@lang('Total Deduction')</td>
                                <td class="num">{{ number_format($deductionTotal, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <table class="money">
            <tr class="net">
                <td>@lang('Net Payable')</td>
                <td class="num">{{ gs('cur_sym') }}{{ number_format($net, 2) }}</td>
            </tr>
        </table>

        <table class="sign">
            <tr>
                <td><div class="line">@lang('Employee Signature')</div></td>
                <td><div class="line">@lang('Prepared By')</div></td>
                <td><div class="line">@lang('Authorised Signature')</div></td>
            </tr>
        </table>
    </div>
@endforeach
</body>

</html>
