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

    @if($status === 'processing')

        <noscript>

            <meta
                http-equiv="refresh"
                content="4"
            >

        </noscript>

    @endif


    <title>
        Account Activation
    </title>


    <style>

        * {
            box-sizing: border-box;
        }


        body {
            margin: 0;
            padding: 0;

            min-height: 100vh;

            background-color: #FFFFFF;

            font-family:
                Arial,
                Helvetica,
                sans-serif;
        }


        .page {
            min-height: 100vh;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 32px 20px;
        }


        .card {
            width: 100%;
            max-width: 480px;

            background-color: #FFFFFF;

            border: 1px solid #F0E2BE;

            border-radius: 20px;

            overflow: hidden;

            box-shadow:
                0 20px 60px
                rgba(169, 122, 46, 0.08);
        }


        .content {
            padding:
                44px
                40px
                38px;
        }


        /*
        |--------------------------------------------------------------------------
        | Brand
        |--------------------------------------------------------------------------
        */

        .brand {
            display: flex;

            align-items: center;
            justify-content: center;

            margin-bottom: 30px;
        }


        .brand-logo {
            padding-right: 14px;
        }


        .brand-logo img {
            width: 48px;
            height: 48px;

            display: block;
        }


        .brand-text {
            border-left:
                1px solid #F0E2BE;

            padding-left: 14px;
        }


        .brand-label {
            font-size: 12px;

            color: #B3A374;

            letter-spacing: 0.5px;

            margin-bottom: 2px;
        }


        .brand-name {
            font-family:
                Georgia,
                "Times New Roman",
                serif;

            font-style: italic;

            font-size: 22px;

            color: #A97A2E;

            white-space: nowrap;
        }


        /*
        |--------------------------------------------------------------------------
        | Status
        |--------------------------------------------------------------------------
        */

        .status-icon {
            width: 72px;
            height: 72px;

            margin:
                8px auto
                24px;

            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 30px;

            border:
                1px solid #F0E2BE;

            background-color: #FFFBF0;
        }


        .status-title {
            margin:
                0 0
                14px;

            text-align: center;

            font-family:
                Georgia,
                "Times New Roman",
                serif;

            font-size: 25px;
            font-weight: normal;

            color: #2B2320;
        }


        .status-description {
            margin: 0;

            text-align: center;

            font-size: 15px;
            line-height: 1.8;

            color: #8A7A57;
        }


        .status-box {
            margin-top: 28px;

            padding:
                14px
                20px;

            text-align: center;

            background-color: #FFFBF0;

            border:
                1px solid #F0E2BE;

            border-radius: 30px;

            font-size: 13px;

            color: #8A7A57;
        }


        .divider {
            height: 1px;

            margin:
                30px 0
                20px;

            background-color: #F0E2BE;
        }


        .footer-message {
            text-align: center;

            font-size: 12.5px;

            line-height: 1.7;

            color: #B3A374;
        }


        .footer {
            padding:
                22px
                24px;

            text-align: center;

            background-color: #FFFBF0;

            border-top:
                1px solid #F0E2BE;

            font-size: 12px;

            color: #B3A374;
        }


        /*
        |--------------------------------------------------------------------------
        | Processing Loader
        |--------------------------------------------------------------------------
        */

        .loader {
            width: 32px;
            height: 32px;

            border-radius: 50%;

            border:
                3px solid #F0E2BE;

            border-top-color:
                #C99845;

            animation:
                spin 0.9s linear infinite;
        }


        @keyframes spin {

            to {
                transform:
                    rotate(360deg);
            }

        }


        /*
        |--------------------------------------------------------------------------
        | Completed
        |--------------------------------------------------------------------------
        */

        .completed-icon {
            color: #A97A2E;

            font-size: 34px;
        }


        /*
        |--------------------------------------------------------------------------
        | Expired / Failed
        |--------------------------------------------------------------------------
        */

        .expired-icon {
            color: #D49A39;

            font-size: 31px;
        }


        .failed-icon {
            color: #B45309;

            font-size: 31px;
        }


        /*
        |--------------------------------------------------------------------------
        | Retry Button
        |--------------------------------------------------------------------------
        */

        .retry-form {
            margin-top: 22px;

            text-align: center;
        }


        .retry-button {
            width: 100%;

            padding:
                14px
                24px;

            border: none;

            border-radius: 12px;

            background-color: #A97A2E;

            color: #FFFFFF;

            font-size: 14px;
            font-weight: 600;

            cursor: pointer;

            transition:
                background-color 0.2s ease,
                transform 0.2s ease,
                box-shadow 0.2s ease;

            box-shadow:
                0 8px 22px
                rgba(169, 122, 46, 0.18);
        }


        .retry-button:hover {
            background-color: #926725;

            transform:
                translateY(-1px);

            box-shadow:
                0 10px 26px
                rgba(169, 122, 46, 0.24);
        }


        .retry-button:active {
            transform:
                translateY(0);
        }


        /*
        |--------------------------------------------------------------------------
        | Responsive
        |--------------------------------------------------------------------------
        */

        @media (
            max-width: 520px
        ) {

            .page {
                padding:
                    20px
                    14px;
            }


            .content {
                padding:
                    36px
                    24px
                    32px;
            }


            .brand-name {
                font-size: 19px;
            }


            .status-title {
                font-size: 23px;
            }

        }

    </style>

</head>


<body>


<div class="page">


    <div class="card">


        <div class="content">


            <!-- Brand -->

            <div class="brand">


                <div class="brand-logo">

                    <img
                        src="{{ asset('images/onsetway-icon.png') }}"
                        alt="Onset Way"
                    >

                </div>


                <div class="brand-text">

                    <div class="brand-label">
                        ACCOUNT ACTIVATION
                    </div>

                    <div class="brand-name">
                        Onset Way
                    </div>

                </div>


            </div>



            {{-- PROCESSING --}}

            @if($status === 'processing')


                <div class="status-icon">

                    <div class="loader"></div>

                </div>


                <h1 class="status-title">

                    Setting Up Your Account

                </h1>


                <p class="status-description">

                    Your payment has been confirmed.

                    <br>

                    We are now preparing your
                    system.

                </p>


                <div
                    class="status-box"
                    id="processing-box"
                >

                    Creating your environment...

                    <br>

                    Please keep this page open.

                </div>


                <div class="divider"></div>


                <div
                    class="footer-message"
                    id="processing-note"
                >

                    This page will refresh automatically
                    while your account is being prepared.

                </div>



            {{-- COMPLETED --}}

            @elseif($status === 'completed')


                <div class="status-icon completed-icon">

                    ✓

                </div>


                <h1 class="status-title">

                    Your Account Is Ready

                </h1>


                <p class="status-description">

                    Your system has been
                    activated successfully.

                    <br>

                    Everything is ready for you
                    to get started.

                </p>


                <div class="status-box">

                    Activation completed successfully

                </div>


                <div class="divider"></div>


                <div class="footer-message">

                    Your Onset Way environment
                    is now active.

                </div>



            {{-- EXPIRED --}}

            @elseif($status === 'expired')


                <div class="status-icon expired-icon">

                    !

                </div>


                <h1 class="status-title">

                    Activation Link Expired

                </h1>


                <p class="status-description">

                    This activation link
                    is no longer valid.

                    <br>

                    Please request a new
                    activation link.

                </p>


                <div class="status-box">

                    Your subscription remains safe
                    and has not been activated yet.

                </div>


                <div class="divider"></div>


                <div class="footer-message">

                    If you need assistance,
                    please contact Onset Way support.

                </div>



            {{-- FAILED --}}

            @elseif($status === 'failed')


                <div class="status-icon failed-icon">

                    !

                </div>


                <h1 class="status-title">

                    Activation Could Not Be Completed

                </h1>


                <p class="status-description">

                    We couldn't finish setting up
                    your system.

                    <br>

                    Your payment and subscription
                    are safe.

                </p>


                <div class="status-box">

                    The setup process encountered
                    a temporary issue.

                    <br>

                    You can safely try again.

                </div>


                <form
                    class="retry-form"
                    method="POST"
                    action="{{ route(
                        'client.activation.retry',
                        [
                            'token' => $token
                        ]
                    ) }}"
                >

                    @csrf


                    <button
                        type="submit"
                        class="retry-button"
                    >

                        Retry Activation

                    </button>

                </form>


                <div class="divider"></div>


                <div class="footer-message">

                    If the issue continues,
                    please contact Onset Way support.

                </div>



            {{-- INVALID --}}

            @else


                <div class="status-icon failed-icon">

                    ×

                </div>


                <h1 class="status-title">

                    Invalid Activation Link

                </h1>


                <p class="status-description">

                    This activation link is
                    invalid or no longer available.

                </p>


                <div class="divider"></div>


                <div class="footer-message">

                    Please check the link in your
                    activation email.

                </div>


            @endif


        </div>


        <!-- Footer -->

        <div class="footer">

            &copy;
            {{ date('Y') }}
            Onset Way.
            All rights reserved.

        </div>


    </div>


</div>



@if($status === 'processing')

<script>

    /*
    |--------------------------------------------------------------------------
    | Bounded Polling
    |--------------------------------------------------------------------------
    |
    | Reload every 4 seconds for a maximum of 30 attempts.
    |
    */

    (function () {

        const MAX_ATTEMPTS = 30;
        const INTERVAL_MS  = 4000;
        const PREFIX       = '#a=';


        let attempts = 0;


        if (
            window.location.hash.indexOf(
                PREFIX
            ) === 0
        ) {

            attempts = parseInt(
                window.location.hash.slice(
                    PREFIX.length
                ),
                10
            ) || 0;

        }


        if (
            attempts >= MAX_ATTEMPTS
        ) {

            const box =
                document.getElementById(
                    'processing-box'
                );


            if (box) {

                box.innerHTML =
                    'This is taking longer than usual.'
                    + '<br>Your subscription is safe — you can close this page.';

            }


            const note =
                document.getElementById(
                    'processing-note'
                );


            if (note) {

                note.textContent =
                    'Contact Onset Way support if the setup does not complete.';

            }


            const loader =
                document.querySelector(
                    '.loader'
                );


            if (loader) {

                loader.style.animation =
                    'none';

                loader.style.borderTopColor =
                    '#F0E2BE';

            }


            return;

        }


        setTimeout(
            function () {

                window.location.hash =
                    PREFIX.slice(1)
                    + (attempts + 1);


                window.location.reload();

            },
            INTERVAL_MS
        );

    })();

</script>

@else

<script>

    /*
    |--------------------------------------------------------------------------
    | Clear Processing Counter
    |--------------------------------------------------------------------------
    */

    if (
        window.location.hash.indexOf(
            '#a='
        ) === 0
    ) {

        history.replaceState(
            null,
            '',
            window.location.pathname
            + window.location.search
        );

    }

</script>

@endif


</body>

</html>