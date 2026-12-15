{{--
    The top of every report, the same on screen-print and in the PDF:
    company logo, name, address and phone; the report title; the period; and
    any filters the report was run with.

    Plain tables, no flexbox, so the PDF engine draws it the same way.

    Expects: $reportTitle; optional $period (text), $filters (label => value),
    $embedLogo (true for the PDF: the logo goes in as data, never fetched).
--}}
@php
    $logoFile = public_path('assets/images/logoIcon/logo.png');
    $logoSrc = null;
    if (is_file($logoFile)) {
        $logoSrc = ($embedLogo ?? false)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoFile))
            : asset('assets/images/logoIcon/logo.png');
    }
    $filters = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '' && $v !== []);
@endphp
<table class="rpt-letterhead" style="width:100%; border-collapse:collapse; border:none; margin-bottom:6px">
    <tr>
        <td style="width:30%; border:none; vertical-align:middle; padding:0">
            @if ($logoSrc)<img src="{{ $logoSrc }}" alt="" style="max-height:46px; max-width:170px">@endif
        </td>
        <td style="border:none; text-align:right; vertical-align:middle; padding:0; font-size:10px; color:#444">
            <div style="font-size:15px; font-weight:bold; color:#14213d">{{ gs('site_name') }}</div>
            @if (gs('address'))<div>{{ gs('address') }}</div>@endif
            @if (gs('phone'))<div>@lang('Phone'): {{ gs('phone') }}</div>@endif
        </td>
    </tr>
</table>
<div class="rpt-titlebar" style="border-top:2px solid #14213d; border-bottom:1px solid #c9ced6; padding:6px 0; margin-bottom:8px; text-align:center">
    <div style="font-size:15px; font-weight:bold; letter-spacing:.3px; color:#14213d">{{ __($reportTitle) }}</div>
    @if (!empty($period))<div style="font-size:10.5px; color:#333">{{ $period }}</div>@endif
    @if ($filters)
        <div style="font-size:9.5px; color:#555">
            @foreach ($filters as $label => $value){{ __($label) }}: <strong>{{ $value }}</strong>@if (!$loop->last) &nbsp;·&nbsp; @endif @endforeach
        </div>
    @endif
</div>
