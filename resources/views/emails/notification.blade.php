<!DOCTYPE html>
<html>
<body style="margin:0; padding:0; background:#f5f5f4; font-family: Arial, Helvetica, sans-serif;">
    <div style="max-width:480px; margin:0 auto; padding:32px 24px;">
        <div style="background:#fff; border-radius:16px; padding:32px; border:1px solid #e7e5e4;">
            <p style="font-size:12px; color:#78716c; margin:0 0 8px; text-transform:uppercase; letter-spacing:0.08em; font-weight:bold;">Smart Market</p>
            <h1 style="font-size:20px; color:#1c1917; margin:0 0 16px;">{{ $title }}</h1>

            @foreach($paragraphs as $paragraph)
                <p style="font-size:14px; color:#57534e; line-height:1.6; margin:0 0 16px;">{{ $paragraph }}</p>
            @endforeach

            @isset($code)
                <div style="background:#fff7ed; border:1px solid #fed7aa; border-radius:12px; padding:16px; margin:0 0 20px; text-align:center;">
                    <p style="font-size:11px; font-weight:bold; color:#c2410c; text-transform:uppercase; letter-spacing:0.06em; margin:0 0 6px;">{{ $codeLabel ?? 'Code' }}</p>
                    <p style="font-size:28px; font-weight:bold; color:#9a3412; letter-spacing:0.25em; margin:0; font-family:'Courier New', monospace;">{{ $code }}</p>
                </div>
            @endisset

            @isset($details)
                <table role="presentation" style="width:100%; border-collapse:collapse; margin:0 0 20px; font-size:14px;">
                    @foreach($details as $label => $value)
                        <tr>
                            <td style="padding:8px 0; color:#78716c; border-top:1px solid #f5f5f4; vertical-align:top; width:35%;">{{ $label }}</td>
                            <td style="padding:8px 0; color:#1c1917; border-top:1px solid #f5f5f4; font-weight:bold; text-align:right;">{{ $value }}</td>
                        </tr>
                    @endforeach
                </table>
            @endisset

            @isset($reason)
                <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:12px; padding:16px; margin:0 0 20px;">
                    <p style="font-size:11px; font-weight:bold; color:#b91c1c; text-transform:uppercase; letter-spacing:0.06em; margin:0 0 6px;">{{ $reasonLabel ?? 'Reason' }}</p>
                    <p style="font-size:14px; color:#991b1b; margin:0; line-height:1.5;">{{ $reason }}</p>
                </div>
            @endisset

            @isset($ctaUrl)
                <a href="{{ $ctaUrl }}" style="display:inline-block; background:#ea580c; color:#fff; text-decoration:none; font-weight:bold; font-size:14px; padding:12px 24px; border-radius:10px; margin-top:4px;">
                    {{ $ctaText }}
                </a>
            @endisset

            <p style="font-size:12px; color:#a8a29e; margin:24px 0 0; padding-top:20px; border-top:1px solid #f5f5f4;">
                Smart Market — Surigao del Sur local marketplace
            </p>
        </div>
    </div>
</body>
</html>
