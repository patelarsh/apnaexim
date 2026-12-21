<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $heading }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #17212E; background: #F7F8FA; padding: 24px;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 6px; padding: 24px;">
        <tr>
            <td>
                <p style="font-size: 14px; font-weight: 600; color: #102B46; margin: 0 0 16px;">ApnaExim</p>
                <h1 style="font-size: 18px; font-weight: 600; margin: 0 0 12px;">{{ $heading }}</h1>
                <p style="font-size: 14px; line-height: 1.5; margin: 0 0 20px;">{{ $bodyText }}</p>
                <p style="margin: 0 0 20px;">
                    <a href="{{ $actionUrl }}" style="display: inline-block; background: #087F70; color: #FFFFFF; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-size: 14px; font-weight: 500;">{{ $actionLabel }}</a>
                </p>
                <p style="font-size: 12px; color: #475569; word-break: break-all; margin: 0 0 12px;">Or copy this link: {{ $actionUrl }}</p>
                <p style="font-size: 12px; color: #475569; border-top: 1px solid #E2E8F0; padding-top: 12px; margin: 0;">{{ $footerNote }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
