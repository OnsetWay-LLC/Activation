{{--
  ألوان لوحة Velora — نفس المستخدمة في لوحة الأدمن:
    ivory #F6F3EE · sand #E7DED2 · taupe #CDBFB2
    greige #AFA79E · charcoal #2B2B2B · muted #8A8177 · line #E3DDD5
--}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no" />
<title>Reset Your Password</title>
</head>
<body style="margin:0; padding:0; background-color:#F6F3EE;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F6F3EE;">
    <tr>
      <td align="center" style="padding:40px 20px;">

        {{-- الشعار فوق البطاقة، زي شاشات اللوحة بالضبط --}}
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:26px;">
          <tr>
            <td align="center">
              <img src="{{ $message->embed(public_path('images/onsetway-icon.png')) }}" width="52" height="52" alt="" style="display:block; border:0; margin:0 auto 12px auto;" />
              <div style="font-family:Georgia, 'Times New Roman', serif; font-size:23px; letter-spacing:7px; color:#2B2B2B;">ONSET WAY</div>
              <div style="font-family:Arial, Helvetica, sans-serif; font-size:10px; letter-spacing:3px; color:#AFA79E; text-transform:uppercase; padding-top:6px;">Business Solutions</div>
            </td>
          </tr>
        </table>

        <table role="presentation" width="480" cellpadding="0" cellspacing="0" border="0" style="max-width:480px; width:100%; background-color:#FFFFFF; border:1px solid #E3DDD5; border-radius:16px;">

          <tr>
            <td style="padding:40px 38px 34px 38px;">

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:18px;">
                <tr>
                  <td style="font-family:Arial, Helvetica, sans-serif; font-size:10px; letter-spacing:2.6px; color:#AFA79E; text-transform:uppercase; white-space:nowrap; padding-right:12px;">Reset password</td>
                  <td style="width:100%;"><div style="height:1px; background-color:#E3DDD5; font-size:0; line-height:0;">&nbsp;</div></td>
                </tr>
              </table>

              <div style="font-family:Georgia, 'Times New Roman', serif; font-size:27px; line-height:1.25; color:#2B2B2B; padding-bottom:14px;">
                Choose a New Password
              </div>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:14px; line-height:1.75; color:#8A8177;">
                Hi {{ $user->name }},<br />
                We received a request to reset the password on your admin account.
              </div>

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;">
                <tr>
                  <td align="center" bgcolor="#1A1A1A" style="border-radius:12px; background-color:#1A1A1A;">
                    <a href="{{ $resetUrl }}" target="_blank" style="display:block; padding:15px 0; font-family:Arial, Helvetica, sans-serif; font-size:14px; letter-spacing:0.4px; color:#F6F3EE; text-decoration:none;">Reset Password &nbsp;&rarr;</a>
                  </td>
                </tr>
              </table>

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:22px;">
                <tr>
                  <td style="background-color:#F6F3EE; border:1px solid #E3DDD5; border-radius:10px; padding:13px 18px; font-family:Arial, Helvetica, sans-serif; font-size:12.5px; line-height:1.6; color:#8A8177;" align="center">
                    {{-- المدة بتنقرأ من نفس الإعداد اللي بيحسب expires_at --}}
                    Expires in {{ $expiresInMinutes }} minutes &middot; works only once
                  </td>
                </tr>
              </table>

              <div style="height:1px; background-color:#E3DDD5; margin:28px 0 18px 0; font-size:0; line-height:0;">&nbsp;</div>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:12px; line-height:1.7; color:#AFA79E;">
                If you did not request this, you can ignore this email &mdash; your password stays unchanged.
              </div>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:10.5px; line-height:1.65; color:#CDBFB2; word-break:break-all; padding-top:14px;">
                Button not working? Paste this into your browser:<br />
                {{ $resetUrl }}
              </div>

            </td>
          </tr>

        </table>

        <div style="font-family:Arial, Helvetica, sans-serif; font-size:11px; color:#AFA79E; padding-top:24px;">
          &copy; {{ date('Y') }} Onset Way. All rights reserved.
        </div>

      </td>
    </tr>
  </table>
</body>
</html>
