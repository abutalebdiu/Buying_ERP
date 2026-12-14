<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Product List</title>
    <style>
        table{
            border-collapse: collapse;
            width: 100%;
            text-align: center;
        }
    </style>
</head>

<body>
    <div>
        <table border="1">
            <thead>
                <tr>
                    <th>@lang('SL')</th>
                    <th>@lang('Name')</th>
                    <th>@lang('Code No')</th>
                    <th>@lang('Category')</th>
                    <th>@lang('Brand')</th>
                    <th>@lang('Origin')</th>
                    <th>@lang('Purchase Price')</th>
                    <th>@lang('Sale Price')</th>
                    <th>@lang('Stock')</th>
                    <th>@lang('Status')</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $item)
                    <tr>
                        <td> {{ $loop->iteration }} </td>
                        <td style="text-align: left"> {{ $item->name }} </td>
                        <td> {{ $item->code }} </td>
                        <td> {{ optional($item->category)->name }} </td>
                        <td> {{ optional($item->brand)->name }} </td>
                        <td> {{ optional($item->country)->name }} </td>
                        <td> {{ $item->purchase_price }}</td>
                        <td> {{ $item->sale_price }}</td>
                        <td> {{ $stockMap[$item->id] ?? $item->getstock($item->id) }} </td>
                        <td>
                            {{ $item->status }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include("report.inc.printed_by")
</body>

</html>
