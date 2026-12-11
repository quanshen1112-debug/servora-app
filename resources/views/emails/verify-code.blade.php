<!doctype html>
<html>
<body style="margin:0;padding:24px;background:#f6f3ee;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <div style="max-width:480px;margin:0 auto;background:#ffffff;border-radius:12px;padding:28px;border:1px solid #e2e8f0;text-align:center;">
        <p style="margin:0 0 4px;font-size:13px;font-weight:bold;color:#1f7a6d;">SERVORA</p>
        <h2 style="margin:0 0 12px;font-size:20px;">Hello {{ $name }}, confirm your email</h2>
        <p style="margin:0 0 16px;font-size:14px;color:#475569;">Type this code on Servora to confirm your email address:</p>
        <p style="margin:0 0 16px;font-size:34px;font-weight:bold;letter-spacing:8px;background:#f1f5f9;border-radius:10px;padding:14px 0;">{{ $code }}</p>
        <p style="margin:0;font-size:13px;color:#64748b;">The code works for {{ $minutes }} minutes. Servora staff will never ask you for this code.</p>
        <p style="margin:16px 0 0;font-size:12px;color:#94a3b8;">If you did not ask for this, ignore this email.</p>
    </div>
</body>
</html>
