<div style="font-family: Arial, sans-serif; font-size: 14px; color: #222;">
    <p>Dear {{ $statement['name'] }},</p>
    @if (trim((string) $note) !== '')
        <p>{!! nl2br(e($note)) !!}</p>
    @endif
    <p>Please find attached your ledger statement up to
        <strong>{{ date('d M Y', strtotime($statement['to'] ?: date('Y-m-d'))) }}</strong>.</p>
    <p>Balance:
        <strong>{{ gs('cur_text') }} {{ number_format(abs($statement['closing']), 2) }} ({{ $statement['closingOn'] }})</strong></p>
    <p>Regards,<br>{{ gs('site_name') }}<br>{{ gs('address') }}@if (gs('phone'))<br>{{ gs('phone') }}@endif</p>
</div>
