<!DOCTYPE html>
<html>
<body style="margin:0; padding:0; background:#f5f5f4; font-family: Arial, Helvetica, sans-serif;">
    <div style="max-width:480px; margin:0 auto; padding:32px 24px;">
        <div style="background:#fff; border-radius:16px; padding:32px; border:1px solid #e7e5e4;">
            <p style="font-size:14px; color:#78716c; margin:0 0 8px;">Smart Market — Password Reset</p>
            <h1 style="font-size:20px; color:#1c1917; margin:0 0 16px;">Your password reset code</h1>
            <div style="font-size:32px; font-weight:bold; letter-spacing:6px; color:#ea580c; background:#fff7ed; border-radius:12px; padding:16px; text-align:center; margin:0 0 16px;">
                {{ $code }}
            </div>
            <p style="font-size:13px; color:#78716c; margin:0;">
                This code expires in {{ $expiresInMinutes }} minutes. If you didn't request a password reset, you can ignore this email.
            </p>
        </div>
    </div>
</body>
</html>
