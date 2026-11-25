<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="format-detection"
        content="telephone=no, date=no, address=no, email=no, url=no"
    >

    <title>Your Quote Is Ready</title>
</head>

<body
    style="
        margin:0;
        padding:0;
        background-color:#FFFFFF;
        font-family:Arial, Helvetica, sans-serif;
    "
>

<table
    role="presentation"
    width="100%"
    cellpadding="0"
    cellspacing="0"
    border="0"
    style="
        width:100%;
        background-color:#FFFFFF;
    "
>
    <tr>
        <td
            align="center"
            style="
                padding:52px 20px;
            "
        >

            <!-- Main Card -->
            <table
                role="presentation"
                width="480"
                cellpadding="0"
                cellspacing="0"
                border="0"
                style="
                    width:100%;
                    max-width:480px;
                    background-color:#FFFFFF;
                    border:1px solid #EBCB87;
                    border-radius:20px;
                    overflow:hidden;
                "
            >

                <!-- Main Content -->
                <tr>
                    <td
                        align="center"
                        style="
                            padding:42px 40px 20px 40px;
                        "
                    >

                        <!-- Header -->
                        <table
                            role="presentation"
                            cellpadding="0"
                            cellspacing="0"
                            border="0"
                            style="
                                margin:0 auto;
                            "
                        >
                            <tr>

                                <!-- Logo -->
                                <td
                                    valign="middle"
                                    style="
                                        padding-right:16px;
                                    "
                                >
                                    <img
                                        src="{{ $message->embed(public_path('images/onsetway-icon.png')) }}"
                                        width="52"
                                        height="52"
                                        alt="Onset Way"
                                        style="
                                            display:block;
                                            width:52px;
                                            height:52px;
                                            border:0;
                                        "
                                    >
                                </td>

                                <!-- Brand -->
                                <td
                                    valign="middle"
                                    align="left"
                                    style="
                                        border-left:1px solid #F0E2BE;
                                        padding-left:16px;
                                    "
                                >

                                    <div
                                        style="
                                            font-family:Arial, Helvetica, sans-serif;
                                            font-size:12px;
                                            line-height:1.4;
                                            letter-spacing:0.6px;
                                            text-transform:uppercase;
                                            color:#B58C48;
                                            margin-bottom:3px;
                                        "
                                    >
                                        Quote Approved
                                    </div>

                                    <div
                                        style="
                                            font-family:Georgia, 'Times New Roman', serif;
                                            font-size:22px;
                                            line-height:1.3;
                                            font-style:italic;
                                            color:#B67A18;
                                            white-space:nowrap;
                                        "
                                    >
                                        Onset Way
                                    </div>

                                </td>

                            </tr>
                        </table>


                        <!-- Title -->
                        <div
                            style="
                                font-family:Georgia, 'Times New Roman', serif;
                                font-size:24px;
                                line-height:1.4;
                                font-weight:400;
                                color:#261D19;
                                padding-top:30px;
                                padding-bottom:18px;
                            "
                        >
                            Your Quote Is Ready
                        </div>


                        <!-- Greeting -->
                        <div
                            style="
                                font-family:Arial, Helvetica, sans-serif;
                                font-size:15px;
                                line-height:1.8;
                                color:#9B742E;
                                text-align:center;
                                padding-bottom:8px;
                            "
                        >
                            Hi {{ $user->name }},
                        </div>


                        <!-- Description -->
                        <div
                            style="
                                font-family:Arial, Helvetica, sans-serif;
                                font-size:15px;
                                line-height:1.8;
                                color:#9B742E;
                                text-align:center;
                                padding:0 2px 22px 2px;
                            "
                        >
                            Your custom plan quote has been reviewed
                            and approved.
                            Review your quote details below.
                        </div>


                        <!-- Quote Details -->
                        <table
                            role="presentation"
                            width="100%"
                            cellpadding="0"
                            cellspacing="0"
                            border="0"
                            style="
                                width:100%;
                                background-color:#FFFDF8;
                                border:1px solid #F0E2BE;
                                border-radius:14px;
                                overflow:hidden;
                                margin-top:6px;
                            "
                        >

                            <!-- Plan -->
                            <tr>
                                <td
                                    style="
                                        padding:14px 18px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:14px;
                                        color:#9B742E;
                                        border-bottom:1px solid #F0E2BE;
                                    "
                                >
                                    Plan
                                </td>

                                <td
                                    align="right"
                                    style="
                                        padding:14px 18px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:14px;
                                        color:#261D19;
                                        font-weight:700;
                                        border-bottom:1px solid #F0E2BE;
                                    "
                                >
                                    {{ $quote->plan?->name }}
                                </td>
                            </tr>


                            <!-- Users -->
                            <tr>
                                <td
                                    style="
                                        padding:14px 18px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:14px;
                                        color:#9B742E;
                                        border-bottom:1px solid #F0E2BE;
                                    "
                                >
                                    Users
                                </td>

                                <td
                                    align="right"
                                    style="
                                        padding:14px 18px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:14px;
                                        color:#261D19;
                                        font-weight:700;
                                        border-bottom:1px solid #F0E2BE;
                                    "
                                >
                                    {{ $quote->requested_users }}
                                </td>
                            </tr>


                            <!-- Branches -->
                            <tr>
                                <td
                                    style="
                                        padding:14px 18px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:14px;
                                        color:#9B742E;
                                        border-bottom:1px solid #F0E2BE;
                                    "
                                >
                                    Branches
                                </td>

                                <td
                                    align="right"
                                    style="
                                        padding:14px 18px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:14px;
                                        color:#261D19;
                                        font-weight:700;
                                        border-bottom:1px solid #F0E2BE;
                                    "
                                >
                                    {{ $quote->requested_branches }}
                                </td>
                            </tr>


                            <!-- Billing Period -->
                            <tr>
                                <td
                                    style="
                                        padding:14px 18px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:14px;
                                        color:#9B742E;
                                        border-bottom:1px solid #F0E2BE;
                                    "
                                >
                                    Billing Period
                                </td>

                                <td
                                    align="right"
                                    style="
                                        padding:14px 18px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:14px;
                                        color:#261D19;
                                        font-weight:700;
                                        border-bottom:1px solid #F0E2BE;
                                    "
                                >
                                    {{ ucfirst($quote->billing_period) }}
                                </td>
                            </tr>


                            <!-- Final Price -->
                            <tr>
                                <td
                                    style="
                                        padding:17px 18px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:14px;
                                        color:#261D19;
                                        font-weight:700;
                                        background-color:#FFF6E4;
                                    "
                                >
                                    Final Price
                                </td>

                                <td
                                    align="right"
                                    style="
                                        padding:17px 18px;
                                        font-family:Georgia, 'Times New Roman', serif;
                                        font-size:18px;
                                        color:#B67A18;
                                        font-weight:700;
                                        background-color:#FFF6E4;
                                    "
                                >
                                    {{ number_format((float) $quote->final_price, 2) }}
                                </td>
                            </tr>

                        </table>


                        <!-- Continue Notice -->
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
                                    style="
                                        padding:16px 20px;
                                        background-color:#FFF9EC;
                                        border:1px solid #F0E2BE;
                                        border-radius:30px;
                                        font-family:Arial, Helvetica, sans-serif;
                                        font-size:13px;
                                        line-height:1.6;
                                        color:#A47A34;
                                    "
                                >
                                    Open the Onset Way application
                                    to continue with payment.
                                </td>
                            </tr>
                        </table>


                        <!-- Divider -->
                        <table
                            role="presentation"
                            width="100%"
                            cellpadding="0"
                            cellspacing="0"
                            border="0"
                            style="
                                margin-top:30px;
                            "
                        >
                            <tr>
                                <td
                                    style="
                                        height:1px;
                                        background-color:#F0E2BE;
                                    "
                                ></td>
                            </tr>
                        </table>


                        <!-- Bottom Text -->
                        <div
                            style="
                                padding-top:22px;
                                font-family:Arial, Helvetica, sans-serif;
                                font-size:12px;
                                line-height:1.6;
                                color:#BA934E;
                                text-align:center;
                            "
                        >
                            This quote was prepared based on the requirements
                            submitted from your Onset Way account.
                        </div>

                    </td>
                </tr>


                <!-- Footer -->
                <tr>
                    <td
                        align="center"
                        style="
                            background-color:#FFF9EC;
                            border-top:1px solid #F0E2BE;
                            padding:22px 24px;
                            font-family:Arial, Helvetica, sans-serif;
                            font-size:12px;
                            color:#B58C48;
                        "
                    >
                        &copy; {{ date('Y') }} Onset Way.
                        All rights reserved.
                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>

</body>

</html>