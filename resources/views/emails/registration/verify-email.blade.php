{{--
|--------------------------------------------------------------------------
| Verify Email
|--------------------------------------------------------------------------
|
| لوحة Velora الحالية — نفس قيم dashboard/src/index.css بالضبط:
|
|   ivory  #EBE4D8   sand-50 #F4EFE6   line   #D5CAB6
|   taupe  #BFAE9D   greige  #7A7062   muted  #544A3C
|   ink    #1F1B16   mocha   #8F7561
|
| جداول لا divs: Outlook بيتجاهل flex و grid ومعظم الـmargin. وكل
| تنسيق inline لأن <style> بينشال في Gmail.
|
| الشعار بـ$message->embed() — بيتحوّل لمرفق CID، فبيظهر بلا ما
| المستخدم يضغط "عرض الصور". asset() هون بتعطي رابط خارجي بينحجب.
|
--}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no" />
<title>Verify your email</title>
</head>
<body style="margin:0; padding:0; background-color:#EBE4D8;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#EBE4D8;">
  <tr>
    <td align="center" style="padding:40px 20px;">

      {{-- العلامة فوق البطاقة، زي شاشة الدخول --}}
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

            {{-- عنوان صغير مع خط شعري، زي عناوين الأقسام باللوحة --}}
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:18px;">
              <tr>
                <td style="font-family:Georgia,'Times New Roman',serif; font-size:10px; letter-spacing:3px; color:#7A7062; text-transform:uppercase; white-space:nowrap; padding-right:12px;">Account verification</td>
                <td style="width:100%;"><div style="height:1px; background-color:#D5CAB6; font-size:0; line-height:0;">&nbsp;</div></td>
              </tr>
            </table>

            <div style="font-family:Georgia,'Times New Roman',serif; font-size:27px; line-height:1.25; color:#1F1B16; padding-bottom:14px;">
              Let&rsquo;s confirm it&rsquo;s really you
            </div>

            <div style="font-family:Georgia,'Times New Roman',serif; font-size:14.5px; line-height:1.8; color:#544A3C;">
              Hi {{ $userName }},<br />
              Confirm <span style="color:#1F1B16;">{{ $email }}</span> to finish creating your Onset Way account and choose a plan.
            </div>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;">
              <tr>
                {{-- موكا — نفس لون الزر الأساسي في اللوحة وشاشة الدخول --}}
                <td align="center" bgcolor="#8F7561" style="border-radius:12px; background-color:#8F7561;">
                  <a href="{{ $verificationUrl }}" target="_blank" style="display:block; padding:16px 0; font-family:Georgia,'Times New Roman',serif; font-size:13px; letter-spacing:2.6px; text-transform:uppercase; color:#FFFFFF; text-decoration:none;">Verify email&nbsp;&nbsp;&rarr;</a>
                </td>
              </tr>
            </table>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:22px;">
              <tr>
                {{--
                  الـ24 ساعة مكتوبة هون وفي RegistrationService كرقم ثابت
                  في المكانين. لو تغيّرت هناك لازم تتغيّر هون كمان.
                --}}
                <td style="background-color:#F4EFE6; border:1px solid #D5CAB6; border-radius:10px; padding:13px 18px; font-family:Georgia,'Times New Roman',serif; font-size:12.5px; line-height:1.6; color:#544A3C;" align="center">
                  Expires in 24 hours &middot; works only once
                </td>
              </tr>
            </table>

            <div style="height:1px; background-color:#D5CAB6; margin:28px 0 18px 0; font-size:0; line-height:0;">&nbsp;</div>

            <div style="font-family:Georgia,'Times New Roman',serif; font-size:12px; line-height:1.7; color:#7A7062;">
              If you did not create an Onset Way account, you can ignore this email &mdash; nothing will be set up.
            </div>

            <div style="font-family:Georgia,'Times New Roman',serif; font-size:10.5px; line-height:1.65; color:#BFAE9D; word-break:break-all; padding-top:14px;">
              Button not working? Paste this into your browser:<br />
              {{ $verificationUrl }}
            </div>

          </td>
        </tr>
      </table>

      <div style="font-family:Georgia,'Times New Roman',serif; font-size:11px; color:#7A7062; padding-top:24px;">
        &copy; {{ date('Y') }} Onset Way. All rights reserved.
      </div>

    </td>
  </tr>
</table>

</body>
</html>
