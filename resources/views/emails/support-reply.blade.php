<!doctype html>
<html>
<body style="margin:0;padding:24px;background:#f6f3ee;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:12px;padding:28px;border:1px solid #e2e8f0;">
        <p style="margin:0 0 4px;font-size:13px;font-weight:bold;color:#1f7a6d;">SERVORA CUSTOMER SERVICE</p>
        <h2 style="margin:0 0 14px;font-size:20px;">Hello {{ $name }}, we have replied to you</h2>
        <p style="margin:0 0 10px;font-size:15px;line-height:1.5;">Our customer service team has replied to your message about <strong>{{ $subject }}</strong>.</p>
        <p style="margin:0 0 18px;font-size:15px;line-height:1.5;">For your privacy, the reply is not written in this email. Please come back to Servora to read it.</p>
        <p style="margin:0 0 18px;">
            <a href="{{ $viewUrl }}" style="display:inline-block;background:#1f7a6d;color:#ffffff;text-decoration:none;padding:12px 20px;border-radius:8px;font-weight:bold;font-size:15px;">Read the reply on Servora</a>
        </p>
        <p style="margin:0 0 4px;font-size:13px;color:#64748b;">Your reference code: <strong>{{ $code }}</strong></p>
        <p style="margin:14px 0 0;font-size:12px;color:#94a3b8;">If the button does not work, open Servora, choose "Contact customer service" and then "Check my reply", and enter this email and the reference code above.</p>
    </div>
</body>
</html>
