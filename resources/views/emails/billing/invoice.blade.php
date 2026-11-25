<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no" />
<title>Invoice</title>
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
                    <div style="font-family:Arial, Helvetica, sans-serif; font-size:12px; color:#B3A374; letter-spacing:0.5px; margin-bottom:2px;">INVOICE</div>
                    <div style="font-family:Georgia, 'Times New Roman', serif; font-style:italic; font-size:22px; color:#A97A2E; white-space:nowrap;">Onset Way</div>
                  </td>
                </tr>
              </table>

              <div style="font-family:Georgia, 'Times New Roman', serif; font-size:22px; color:#2B2320; padding-top:26px; padding-bottom:14px;">
                Your invoice is ready
              </div>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:15px; line-height:1.8; color:#8A7A57; padding-bottom:6px;">
                Hi {{ $user->name }},<br />
                Thank you for your payment. Here is a summary of invoice
                <strong style="color:#2B2320;">{{ $invoice->invoice_number }}</strong>.
              </div>

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:26px 0 8px 0; border:1px solid #F0E2BE; border-radius:14px; background-color:#FFFBF0;">

                <tr>
                  <td style="padding:16px 20px 6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#8A7A57;" align="left">Plan</td>
                  <td style="padding:16px 20px 6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#2B2320; font-weight:bold;" align="right">{{ $invoice->plan_name }}</td>
                </tr>

                <tr>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#8A7A57;" align="left">Billing period</td>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#2B2320;" align="right">{{ ucfirst($invoice->billing_period) }}</td>
                </tr>

                <tr>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#8A7A57;" align="left">Subtotal</td>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#2B2320;" align="right">{{ number_format((float) $invoice->base_amount, 2) }} JOD</td>
                </tr>

                @if ((float) $invoice->billing_discount_amount > 0)
                <tr>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#8A7A57;" align="left">Billing discount</td>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#2B2320;" align="right">&minus; {{ number_format((float) $invoice->billing_discount_amount, 2) }} JOD</td>
                </tr>
                @endif

                @if ((float) $invoice->additional_discount_amount > 0)
                <tr>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#8A7A57;" align="left">Additional discount</td>
                  <td style="padding:6px 20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#2B2320;" align="right">&minus; {{ number_format((float) $invoice->additional_discount_amount, 2) }} JOD</td>
                </tr>
                @endif

                <tr>
                  <td colspan="2" style="padding:12px 20px 0 20px;">
                    <div style="border-top:1px solid #F0E2BE;"></div>
                  </td>
                </tr>

                <tr>
                  <td style="padding:10px 20px 18px 20px; font-family:Arial, Helvetica, sans-serif; font-size:15px; color:#2B2320; font-weight:bold;" align="left">Total paid</td>
                  <td style="padding:10px 20px 18px 20px; font-family:Arial, Helvetica, sans-serif; font-size:15px; color:#A97A2E; font-weight:bold;" align="right">{{ number_format((float) $invoice->total_amount, 2) }} JOD</td>
                </tr>

              </table>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:12.5px; color:#B3A374; padding-top:14px;">
                Issued on {{ optional($invoice->issued_at)->format('d M Y') }}
                @if ($invoice->paid_at)
                  &middot; Paid on {{ $invoice->paid_at->format('d M Y') }}
                @endif
              </div>

              <div style="border-top:1px solid #F0E2BE; margin:30px 0 18px 0;"></div>

              <div style="font-family:Arial, Helvetica, sans-serif; font-size:12.5px; color:#B3A374; padding-bottom:8px;">
                Keep this email for your records. If anything looks wrong, contact Onset Way support.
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
