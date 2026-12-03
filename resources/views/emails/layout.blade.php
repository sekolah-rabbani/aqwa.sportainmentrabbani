<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('subject', 'AQWA Gym & Fitness Center')</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;color:#0a0a0a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f7;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 2px 24px rgba(10,10,10,.06);">

          <tr>
            <td style="background:#111030;padding:26px 32px;">
              <div style="font-size:20px;font-weight:800;letter-spacing:-.02em;color:#ffffff;">
                AQWA<span style="color:#fdcf0a;">.</span>
              </div>
              <div style="margin-top:4px;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.55);">
                Gym &amp; Fitness Center
              </div>
            </td>
          </tr>

          <tr>
            <td style="padding:32px;">
              @yield('content')
            </td>
          </tr>

          <tr>
            <td style="padding:22px 32px 28px;border-top:1px solid #ececef;">
              <p style="margin:0 0 6px;font-size:12px;line-height:1.6;color:#6e6e73;">
                Jl. AH. Nasution No. 285, Pasanggrahan, Ujung Berung, Bandung 40614
              </p>
              <p style="margin:0;font-size:12px;line-height:1.6;color:#6e6e73;">
                WhatsApp 0851-7537-5475 &middot; Instagram @aqwagymuber
              </p>
              <p style="margin:14px 0 0;font-size:11px;line-height:1.6;color:#9a9a9f;">
                Email ini dikirim otomatis oleh sistem AQWA Gym &amp; Fitness Center.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
