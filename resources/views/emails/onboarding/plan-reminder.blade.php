<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Complete Your Setup
    </title>

</head>

<body style="
    margin:0;
    padding:0;
    background:#FFFFFF;
">

<table
    role="presentation"
    width="100%"
    cellpadding="0"
    cellspacing="0"
    border="0"
    style="
        background:#FFFFFF;
    "
>

<tr>

<td
    align="center"
    style="
        padding:32px 20px;
    "
>

<table
    role="presentation"
    width="480"
    cellpadding="0"
    cellspacing="0"
    border="0"
    style="
        max-width:480px;
        width:100%;
        background:#FFFFFF;
        border:1px solid #F0E2BE;
        border-radius:20px;
    "
>


<tr>

<td
    align="center"
    style="
        padding:44px 40px 38px;
    "
>


<table
    role="presentation"
    cellpadding="0"
    cellspacing="0"
    border="0"
>

<tr>

<td
    valign="middle"
    style="
        padding-right:14px;
    "
>

<img
    src="https://onsetway.com/assets/images/onsetway-icon.png"
    width="48"
    height="48"
    alt="Onset Way"
    style="
        display:block;
        border:0;
    "
>

</td>


<td
    valign="middle"
    style="
        border-left:1px solid #F0E2BE;
        padding-left:14px;
    "
>

<div style="
    font-family:Arial, Helvetica, sans-serif;
    font-size:12px;
    color:#B3A374;
    letter-spacing:.5px;
    margin-bottom:2px;
">
    ACCOUNT SETUP
</div>

<div style="
    font-family:Georgia, 'Times New Roman', serif;
    font-style:italic;
    font-size:22px;
    color:#A97A2E;
    white-space:nowrap;
">
    Onset Way
</div>

</td>

</tr>

</table>


<div style="
    font-family:Georgia, 'Times New Roman', serif;
    font-size:24px;
    color:#2B2320;
    padding-top:28px;
    padding-bottom:14px;
">
    Your Setup Is Waiting
</div>


<div style="
    font-family:Arial, Helvetica, sans-serif;
    font-size:15px;
    line-height:1.8;
    color:#8A7A57;
">

    Hi {{ $user->name }},

    <br><br>

    You're only a few steps away from
    completing your Onset Way setup.

    <br><br>

    Choose the plan that fits your business
    and continue your setup whenever you're ready.

</div>


<table
    role="presentation"
    width="100%"
    cellpadding="0"
    cellspacing="0"
    border="0"
    style="
        margin-top:28px;
    "
>

<tr>

<td
    align="center"
    bgcolor="#C99845"
    style="
        border-radius:12px;
        background:#C99845;
    "
>

<a
    href="{{ $continueUrl }}"
    target="_blank"
    style="
        display:block;
        padding:16px 0;
        font-family:Arial, Helvetica, sans-serif;
        font-size:15px;
        font-weight:bold;
        color:#FFFFFF;
        text-decoration:none;
    "
>
    Continue My Setup
</a>

</td>

</tr>

</table>


@if($expiresAt)

<table
    role="presentation"
    cellpadding="0"
    cellspacing="0"
    border="0"
    style="
        margin:28px auto 8px;
    "
>

<tr>

<td
    align="center"
    style="
        background:#FFFBF0;
        border:1px solid #F0E2BE;
        border-radius:30px;
        padding:12px 24px;
    "
>

<div style="
    font-family:Arial, Helvetica, sans-serif;
    font-size:12px;
    color:#B3A374;
">
    Your setup will remain available until
</div>

<div style="
    margin-top:3px;
    font-family:Arial, Helvetica, sans-serif;
    font-size:14px;
    font-weight:bold;
    color:#2B2320;
">
    {{ $expiresAt->format('d M Y - h:i A') }}
</div>

</td>

</tr>

</table>

@endif


<div style="
    border-top:1px solid #F0E2BE;
    margin:30px 0 18px;
"></div>


<div style="
    font-family:Arial, Helvetica, sans-serif;
    font-size:12.5px;
    line-height:1.7;
    color:#B3A374;
">

    If you've already completed your setup,
    no further action is required.

</div>


</td>

</tr>


<tr>

<td
    align="center"
    style="
        background:#FFFBF0;
        border-top:1px solid #F0E2BE;
        padding:22px 24px;
        font-family:Arial, Helvetica, sans-serif;
        font-size:12px;
        color:#B3A374;
    "
>

    &copy; {{ date('Y') }}
    Onset Way.
    All rights reserved.

</td>

</tr>

</table>

</td>

</tr>

</table>

</body>

</html>