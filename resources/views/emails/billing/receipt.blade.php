<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no" />
<title>Payment Receipt</title>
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
                    <div style="font-family:Arial, Helvetica, sans-serif; font-size:12px; color:#B3A374; letter-spacing:0.5px; margin-bottom:2px;">PAYMENT RECEIPT</div>
                    <div style="font-family:Georgia, 'Times New Roman', serif; font-style:italic; font-size:22px; color:#A97A2E; white-space:nowrap;">Onset Way</div>
                  </td>
                </tr>
              </table>

              <div style="font-family:Georgia, 'Times New Roman', serif; font-size:22px; color:#2B2320; padding-top:26px; padding-bottom:14px;">
                Payment received
              </div>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:15px; line-height:1.8; color:#8A7A57; padding-bottom:6px;">
                Hi {{ $user->name }},<br />
                We have confirmed your payment. This is your official receipt
                <strong style="color:#2B2320;">{{ $receipt->receipt_number }}</strong>.
              </div>

              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px auto 22px auto;">
                <tr>
                  <td style="background-color:#FFFBF0; border:1px solid #F0E2BE; border-radius:30px; padding:14px 30px; font-family:Arial, Helvetica, sans-serif; font-size:22px; font-weight:bold; color:#A97A2E;" align="center">
                    {{ number_format((float) $receipt->amount, 2) }} JOD
                  </td>
                </tr>
              </table>

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 8px 0; border:1px solid #F0E2BE; border-radius:14px; background-color:#FFFBF0;">

                <tr>
                  <td style="padding:16px 20px 6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#8A7A57;" align="left">Payment method</td>
                  <td style="padding:16px 20px 6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#2B2320; font-weight:bold;" align="right">{{ strtoupper($receipt->payment_method) }}</td>
                </tr>

                @if ($receipt->transaction_reference)
                <tr>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#8A7A57;" align="left">Reference</td>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#2B2320;" align="right">{{ $receipt->transaction_reference }}</td>
                </tr>
                @endif

                @if ($receipt->invoice)
                <tr>
                  <td style="padding:6px 20px 18px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#8A7A57;" align="left">Invoice</td>
                  <td style="padding:6px 20px 18px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#2B2320;" align="right">{{ $receipt->invoice->invoice_number }}</td>
                </tr>
                @endif

              </table>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:12.5px; color:#B3A374; padding-top:10px;">
                Received on {{ optional($receipt->issued_at)->format('d M Y') }}
              </div>

              <div style="border-top:1px solid #F0E2BE; margin:30px 0 18px 0;"></div>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:12.5px; color:#B3A374; padding-bottom:8px;">
                Keep this receipt for your records. Your setup begins right after this payment.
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
