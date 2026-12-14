{{--
    Who printed this, and when. Included by every generated PDF.

    Falls back to the employee guard, then to a dash, so a printout produced
    outside an admin session still renders instead of throwing.
--}}
@php
    $printedBy = auth('admin')->user()?->name
        ?? auth('employee')->user()?->name
        ?? '—';
@endphp

<table style="width:100%; border:none; margin-top:14px; font-size:10px; color:#555;">
    <tr>
        <td style="border:none; text-align:left;">
            {{ __('Printed by') }}: <strong>{{ $printedBy }}</strong>
        </td>
        <td style="border:none; text-align:right;">
            {{ __('Printed at') }}: {{ now()->format('d M Y, h:i A') }}
        </td>
    </tr>
</table>
