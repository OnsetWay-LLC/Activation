<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no" />
<title>Activate Your Account</title>
</head>
<body style="margin:0; padding:0; background-color:#FFFFFF;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FFFFFF;">
    <tr>
      <td align="center" style="padding:32px 20px;">

        <table role="presentation" width="480" cellpadding="0" cellspacing="0" border="0" style="max-width:480px; width:100%; background-color:#FFFFFF; border:1px solid #F0E2BE; border-radius:20px;">

          <tr>
            <td style="padding:44px 40px 8px 40px;" align="center">

              <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td valign="middle" style="padding-right:14px;">
                    <img src="{{ $message->embed(public_path('images/onsetway-icon.png')) }}" width="48" height="48" alt="Onset Way" style="display:block; border:0;" />
                  </td>
                  <td valign="middle" style="border-left:1px solid #F0E2BE; padding-left:14px;" align="left">
                    <div style="font-family:Arial, Helvetica, sans-serif; font-size:12px; color:#B3A374; letter-spacing:0.5px; margin-bottom:2px;">ACCOUNT ACTIVATION</div>
                    <div style="font-family:Georgia, 'Times New Roman', serif; font-style:italic; font-size:22px; color:#A97A2E; white-space:nowrap;">Onset Way</div>
                  </td>
                </tr>
              </table>

              <div style="font-family:Georgia, 'Times New Roman', serif; font-size:22px; color:#2B2320; padding-top:26px; padding-bottom:14px;">
                Your Account Is Ready
              </div>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:15px; line-height:1.8; color:#8A7A57; padding-bottom:6px;">
                Hi {{ $user->name }},<br />
                Your payment has been confirmed and your subscription is ready for activation. Click the button below to activate your system.
              </div>

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;">
                <tr>
                  <td align="center" bgcolor="#C99845" style="border-radius:12px; background-color:#C99845; background-image:linear-gradient(135deg, #F4D99A 0%, #C99845 100%);">
                    <a href="{{ $activationUrl }}" target="_blank" style="display:block; padding:16px 0; font-family:Arial, Helvetica, sans-serif; font-size:15px; font-weight:bold; letter-spacing:0.3px; color:#FFFFFF; text-decoration:none;">Activate My Account</a>
                  </td>
                </tr>
              </table>

              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:28px auto 8px auto;">
                <tr>
                  <td style="background-color:#FFFBF0; border:1px solid #F0E2BE; border-radius:30px; padding:12px 24px;" align="center">
                    <div style="font-family:Arial, Helvetica, sans-serif; font-size:12px; color:#B3A374; margin-bottom:2px;">This activation link expires on</div>
                    <div style="font-family:Arial, Helvetica, sans-serif; font-size:14px; font-weight:bold; color:#2B2320;">{{ $expiresAt->format('d M Y - h:i A') }}</div>
                  </td>
                </tr>
              </table>

              <div style="border-top:1px solid #F0E2BE; margin:30px 0 18px 0;"></div>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:12.5px; color:#B3A374; padding-bottom:8px;">
                If you did not request this activation, please ignore this email.
              </div>

            </td>
          </tr>

          <tr>
            <td style="background-color:#FFFBF0; border-top:1px solid #F0E2BE; padding:22px 24px; font-family:Arial, Helvetica, sans-serif; font-size:12px; color:#B3A374;" align="center">
              &copy; {{ date('Y') }} Onset Way. All rights reserved.
            </td>
          </tr>

        </table>

      </td>
    </tr>
  </table>
</body>
</html>