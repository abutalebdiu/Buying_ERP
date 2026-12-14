<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $data['subject'] ?? '' }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#1f2933;">
    <div style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e1e4e8;border-radius:6px;padding:24px;">
        @if (!empty($data['title']))
            <h2 style="margin:0 0 16px;font-size:20px;">{{ $data['title'] }}</h2>
        @endif
        {{-- The body is typed by an admin as plain text: escaped, with line breaks kept. --}}
        <div style="font-size:15px;line-height:1.55;">{!! nl2br(e($data['message_body'] ?? '')) !!}</div>
    </div>
</body>
</html>
