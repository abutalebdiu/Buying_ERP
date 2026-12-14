{{--
    The generic list PDF.

    Driven by the same $columns map App\Exports\ListExport uses, so the PDF and
    the spreadsheet can never drift apart. A listing that wants a bespoke layout
    still passes its own view — this is the default, not a rule.

    Expects: $records, $columns, $title, and optionally $filters (label => value)
    to print the active search/date filters on the page, so a printout says what
    it was filtered by.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body   { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h3     { margin: 0 0 2px; font-size: 16px; }
        .sub   { color: #666; font-size: 10px; margin-bottom: 10px; }
        table  { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #999; padding: 4px 6px; }
        th     { background: #f1f1f1; text-align: center; }
        td     { vertical-align: top; }
        .num   { text-align: right; }
        .empty { text-align: center; color: #777; padding: 14px; }
        tfoot td { font-weight: bold; background: #f1f1f1; }
        @if (count($columns) > 14)
            @page { margin: 18px; }
            body   { font-size: 7.5px; }
            th, td { padding: 3px 2px; }
        @endif
    </style>
</head>

<body>
    <h3>{{ $title }}</h3>

    <div class="sub">
        {{ gs('site_name') }}
        @if (!empty($filters))
            &nbsp;|&nbsp;
            @foreach ($filters as $label => $value)
                {{ __($label) }}: <strong>{{ $value }}</strong>@if (!$loop->last), @endif
            @endforeach
        @endif
    </div>

    <table>
        <thead>
            <tr>
                @foreach (\App\Lib\ListColumns::headings($columns) as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $i => $record)
                <tr>
                    @foreach ($columns as $spec)
                        @php $value = \App\Lib\ListColumns::value($record, $spec, $loop->parent->index); @endphp
                        <td class="{{ is_numeric(str_replace(',', '', (string) $value)) ? 'num' : '' }}">{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($columns) }}">{{ __('No data found') }}</td>
                </tr>
            @endforelse
        </tbody>
        {{-- Optional totals row, as heading => value. --}}
        @if (!empty($footer))
            <tfoot>
                <tr>
                    @foreach (array_keys($columns) as $heading)
                        <td class="num">{{ $footer[$heading] ?? '' }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>

    @include('report.inc.printed_by')
</body>

</html>
