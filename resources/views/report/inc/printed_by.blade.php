{{-- Who printed this, and when. Kept for the views that include it inside their own body. --}}
<table style="width:100%; border:none; margin-top:14px; font-size:9px; color:#555;">
    <tr>
        <td style="border:none; text-align:left;">@lang('Printed by'): <strong>{{ \App\Lib\ReportFormat::printedBy() }}</strong></td>
        <td style="border:none; text-align:right;">@lang('Printed at'): {{ \App\Lib\ReportFormat::printedAt() }}</td>
    </tr>
</table>
