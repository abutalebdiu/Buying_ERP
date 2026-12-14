{{-- Printed export documents: plain A4 HTML in English (decision D09), printed from the browser. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; font-size: 11.5px; color: #1f2933; margin: 0; background: #eef1f5; }
        .sheet { max-width: 210mm; margin: 16px auto; background: #fff; padding: 14mm; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #1d3b5c; padding-bottom: 10px; }
        .company { font-size: 18px; font-weight: 700; color: #1d3b5c; }
        .muted { color: #6b7785; }
        .doc-title { text-align: right; }
        .doc-title h1 { font-size: 20px; margin: 0; letter-spacing: 1px; color: #1d3b5c; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 12px 0; }
        .box { border: 1px solid #d5dbe3; border-radius: 4px; padding: 8px 10px; }
        .box .label { font-size: 9.5px; text-transform: uppercase; letter-spacing: .5px; color: #6b7785; margin-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1d3b5c; color: #fff; font-weight: 600; text-align: left; padding: 6px; font-size: 10.5px; }
        td { border-bottom: 1px solid #e3e7ec; padding: 6px; vertical-align: top; }
        .r { text-align: right; }
        tfoot td { font-weight: 700; border-top: 2px solid #1d3b5c; }
        .words { margin-top: 8px; font-style: italic; }
        .sign { margin-top: 48px; display: flex; justify-content: flex-end; }
        .sign div { border-top: 1px solid #1f2933; width: 220px; text-align: center; padding-top: 4px; }
        .bar { max-width: 210mm; margin: 12px auto 0; text-align: right; }
        .bar button { background: #1d3b5c; color: #fff; border: 0; padding: 7px 16px; border-radius: 4px; cursor: pointer; }
        @media print { body { background: #fff; } .sheet { box-shadow: none; margin: 0; padding: 0; } .bar { display: none; } }
    </style>
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()">Print</button></div>
<div class="sheet">
    <div class="head">
        <div>
            <div class="company">{{ $company->name }}</div>
            @if ($company->address)<div class="muted">{{ $company->address }}</div>@endif
            @if ($company->phone)<div class="muted">Phone: {{ $company->phone }}</div>@endif
        </div>
        <div class="doc-title"><h1>@yield('title')</h1>@yield('ref')</div>
    </div>
    @yield('body')
    <div class="sign"><div>For {{ $company->name }}<br><span class="muted">Authorised signature</span></div></div>
</div>
</body>
</html>
