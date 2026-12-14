<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="format-detection" content="telephone=no,address=no,email=no,date=no">
<title>@yield('subject', 'AQWA Gym & Fitness Center')</title>
<style>
  body, table, td, p, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
  table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
  img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
  body { margin: 0 !important; padding: 0 !important; width: 100% !important; }

  /* Layar sempit: kurangi padding, tumpuk baris label/nilai, perkecil judul */
  @media only screen and (max-width: 600px) {
    .aq-wrap { padding: 16px 10px !important; }
    .aq-card { border-radius: 14px !important; }
    .aq-pad { padding: 22px 18px !important; }
    .aq-head { padding: 20px 18px !important; }
    .aq-foot { padding: 18px 18px 22px !important; }
    .aq-h1 { font-size: 20px !important; line-height: 1.3 !important; }
    .aq-lead { font-size: 15px !important; line-height: 1.6 !important; }
    .aq-btn a { display: block !important; width: 100% !important; box-sizing: border-box !important; text-align: center !important; }
    .aq-amount { font-size: 24px !important; }
    .aq-row-label, .aq-row-value {
      display: block !important;
      width: 100% !important;
      text-align: left !important;
      padding: 0 !important;
    }
    .aq-row-value { padding-bottom: 10px !important; }
    .aq-row-label { padding-top: 10px !important; font-size: 12px !important; }
    .aq-row-first .aq-row-label { padding-top: 0 !important; }
    .aq-break { word-break: break-all !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#f4f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0a0a0a;">
  <div style="display:none;font-size:1px;color:#f4f4f6;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;">
    @yield('preheader', 'Informasi dari AQWA Gym & Fitness Center.')
  </div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f4f6;">
    <tr>
      <td align="center" class="aq-wrap" style="padding:28px 16px;">

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="aq-card"
               style="max-width:560px;width:100%;background:#ffffff;border-radius:18px;overflow:hidden;box-shadow:0 2px 20px rgba(10,10,10,.06);">

          <tr>
            <td class="aq-head" style="background:#111030;padding:24px 28px;">
              <div style="font-size:20px;font-weight:800;letter-spacing:-.02em;color:#ffffff;line-height:1.2;">
                AQWA<span style="color:#fdcf0a;">.</span>
              </div>
              <div style="margin-top:4px;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.55);">
                Gym &amp; Fitness Center
              </div>
            </td>
          </tr>

          <tr>
            <td class="aq-pad" style="padding:28px;">
              @yield('content')
            </td>
          </tr>

          <tr>
            <td class="aq-foot" style="padding:20px 28px 24px;border-top:1px solid #ececef;background:#fafafb;">
              <p style="margin:0 0 6px;font-size:12px;line-height:1.6;color:#6e6e73;">
                Jl. AH. Nasution No. 285, Pasanggrahan, Ujung Berung, Bandung 40614
              </p>
              <p style="margin:0 0 10px;font-size:12px;line-height:1.6;color:#6e6e73;">
                WhatsApp <a href="https://wa.me/6285175375475" style="color:#111030;text-decoration:underline;">0851-7537-5475</a>
                &middot; Instagram
                <a href="https://www.instagram.com/aqwagymuber/" style="color:#111030;text-decoration:underline;">@aqwagymuber</a>
              </p>
              <p style="margin:0;font-size:11px;line-height:1.6;color:#9a9a9f;">
                Email ini dikirim otomatis oleh sistem AQWA Gym &amp; Fitness Center.
                Kalau kamu tidak merasa melakukan tindakan ini, abaikan saja email ini.
              </p>
            </td>
          </tr>

        </table>

      </td>
    </tr>
  </table>
</body>
</html>
