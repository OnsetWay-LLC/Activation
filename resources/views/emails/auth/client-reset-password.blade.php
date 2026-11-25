{{--
|--------------------------------------------------------------------------
| Client Password Reset
|--------------------------------------------------------------------------
|
| نفس بنية emails/registration/verify-email.blade.php ونفس لوحة
| Velora — جداول لا divs، وكل تنسيق inline لأن <style> بينشال في
| Gmail و Outlook بيتجاهل flex و grid.
|
| الشعار بـ$message->embed() — مرفق CID بيظهر بلا ما المستخدم
| يضغط "عرض الصور".
|
| المدة من config('client.reset_password_ttl') — نفس المصدر اللي
| بتحسب منه الخدمة expires_at، فما بينجرفوا.
|
--}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no" />
<title>Reset your password</title>
</head>
<body style="margin:0; padding:0; background-color:#EBE4D8;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#EBE4D8;">
  <tr>
    <td align="center" style="padding:40px 20px;">

      <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:26px;">
        <tr>
          <td align="center">
            <img src="{{ $message->embed(public_path('images/onsetway-icon.png')) }}" width="54" height="54" alt="" style="display:block; border:0; margin:0 auto 14px auto;" />
            <div style="font-family:Georgia,'Times New Roman',serif; font-size:23px; letter-spacing:8px; color:#1F1B16;">ONSET&nbsp;WAY</div>
            <div style="font-family:Georgia,'Times New Roman',serif; font-size:10px; letter-spacing:4px; color:#7A7062; text-transform:uppercase; padding-top:8px;">Business Platform</div>
          </td>
        </tr>
      </table>

      <table role="presentation" width="500" cellpadding="0" cellspacing="0" border="0" style="max-width:500px; width:100%; background-color:#FFFFFF; border:1px solid #D5CAB6; border-radius:16px;">
        <tr>
          <td style="padding:40px 38px 34px 38px;">

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:18px;">
              <tr>
                <td style="font-family:Georgia,'Times New Roman',serif; font-size:10px; letter-spacing:3px; color:#7A7062; text-transform:uppercase; white-space:nowrap; padding-right:12px;">Password reset</td>
                <td style="width:100%;"><div style="height:1px; background-color:#D5CAB6; font-size:0; line-height:0;">&nbsp;</div></td>
              </tr>
            </table>

            <h1 style="margin:0 0 14px 0; font-family:Georgia,'Times New Roman',serif; font-size:27px; font-weight:400; line-height:1.25; color:#1F1B16;">Reset your password</h1>

            <p style="margin:0 0 22px 0; font-family:Georgia,'Times New Roman',serif; font-size:14.5px; line-height:1.8; color:#544A3C;">
              Hello{{ $user->name ? ' ' . $user->name : '' }}, we received a request to reset the password
              for your Onset Way account. Choose a new one with the button below.
            </p>

            {{-- الزر كجدول: Outlook ما بيحترم padding على <a> --}}
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
              <tr>
                <td align="center" style="padding:4px 0 22px 0;">
                  <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                      <td align="center" bgcolor="#8F7561" style="border-radius:12px;">
                        <a href="{{ $resetUrl }}" style="display:inline-block; padding:16px 38px; font-family:Georgia,'Times New Roman',serif; font-size:13px; letter-spacing:2.6px; text-transform:uppercase; color:#FFFFFF; text-decoration:none; border-radius:12px;">Reset password</a>
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
            </table>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F4EFE6; border:1px solid #D5CAB6; border-radius:10px;">
              <tr>
                <td style="padding:13px 18px; font-family:Georgia,'Times New Roman',serif; font-size:12.5px; line-height:1.6; color:#544A3C;">
                  This link expires in {{ $minutes }} minutes and works once.
                  If you did not ask for it, nothing has changed &mdash; you can ignore this email.
                </td>
              </tr>
            </table>

            {{-- الرابط كنص: بعض العملاء بيعطّلوا الأزرار أو بيقصّوها --}}
            <div style="height:1px; background-color:#D5CAB6; font-size:0; line-height:0; margin:28px 0 18px 0;">&nbsp;</div>

            <p style="margin:0 0 6px 0; font-family:Georgia,'Times New Roman',serif; font-size:12px; line-height:1.7; color:#7A7062;">
              If the button does not work, copy this link into your browser:
            </p>
            <p style="margin:0; font-family:'Courier New',Courier,monospace; font-size:11.5px; line-height:1.6; color:#8F7561; word-break:break-all;">{{ $resetUrl }}</p>

          </td>
        </tr>

        <tr>
          <td style="padding:18px 24px; background-color:#F4EFE6; border-top:1px solid #D5CAB6; border-radius:0 0 16px 16px; text-align:center; font-family:Georgia,'Times New Roman',serif; font-size:11px; color:#7A7062;">
            &copy; {{ date('Y') }} Onset Way. All rights reserved.
          </td>
        </tr>
      </table>

    </td>
  </tr>
</table>

</body>
</html>
