<!DOCTYPE html>
<html>
<body style="margin:0; padding:0; background:#f5f5f4; font-family: Arial, Helvetica, sans-serif;">
    <div style="max-width:480px; margin:0 auto; padding:32px 24px;">
        <div style="background:#fff; border-radius:16px; padding:32px; border:1px solid #e7e5e4;">
            <h1 style="font-size:20px; color:#1c1917; margin:0 0 16px;">SMTP is working ✓</h1>
            <p style="font-size:14px; color:#57534e; margin:0 0 8px;">
                This is a test email from your Smart Market admin settings page.
            </p>
            <p style="font-size:13px; color:#78716c; margin:0;">
                Sent at {{ $sentAt->format('M d, Y g:i A') }}.
            </p>
        </div>
    </div>
</body>
</html>
