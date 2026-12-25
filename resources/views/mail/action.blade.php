<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head><meta charset="utf-8"></head>
    <body style="margin:0;padding:24px;background:#fffbeb;color:#1e293b;font-family:sans-serif;font-size:18px;line-height:1.6">
        <div style="max-width:480px;margin:0 auto">
            <p style="font-size:22px;font-weight:bold;color:#047857">{{ config('app.name') }}</p>
            <p>{{ $intro }}</p>
            <p><a href="{{ $url }}" style="display:inline-block;padding:12px 24px;border-radius:16px;background:#047857;color:#ffffff;font-weight:bold;text-decoration:none">{{ $action }}</a></p>
            <p>{{ $outro }}</p>
        </div>
    </body>
</html>
