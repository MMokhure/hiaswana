<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f2f5fa;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f2f5fa;padding:24px 0;"><tr><td align="center">
  <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:10px;overflow:hidden;">
    <tr><td style="background:#264A9D;border-bottom:4px solid #47C4F2;padding:18px 24px;color:#ffffff;">
      <div style="font-size:20px;font-weight:bold;letter-spacing:1px;">HIASWANA</div>
      <div style="font-size:12px;color:#cfe9f8;">Health Informatics Association of Botswana</div>
    </td></tr>
    <tr><td style="padding:24px;font-size:15px;line-height:1.6;">
      @yield('body')
      <p style="margin-top:24px;">{!! nl2br(e(setting('mail_signoff', "Kind regards,\nHIASWANA Secretariat"))) !!}</p>
    </td></tr>
    <tr><td style="background:#f7f9fc;padding:14px 24px;font-size:11px;color:#6b7280;">
      @hasSection('footer')
        @yield('footer')
      @else
      You are receiving this email because you applied for or hold membership of HIASWANA.
      Questions? Contact {{ setting('contact_email', 'info@hiaswana.co.bw') }}.
      @endif
    </td></tr>
  </table>
</td></tr></table>
</body></html>
