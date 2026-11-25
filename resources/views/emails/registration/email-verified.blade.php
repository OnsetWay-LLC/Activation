{{--
|--------------------------------------------------------------------------
| Email Verification Result
|--------------------------------------------------------------------------
|
| صفحة كاملة مرسومة على السيرفر بدل نافذة SweetAlert.
|
| كانت تحمّل sweetalert2 من CDN وترسم كل إشي بجافاسكربت. مشكلتان:
| لو الـCDN محجوب أو الجافاسكربت مطفي بيطلع للمستخدم صفحة بيضا
| فاضية تماماً — وهاي آخر خطوة في التسجيل، أسوأ مكان يصير فيه هيك.
| والثانية إنها نافذة منبثقة فوق فراغ، مش صفحة تشبه المشروع.
|
| الحالات الأربعة من RegistrationService::verifyEmail():
|   verified · already_verified · expired · invalid
|
| اللوحة نفس dashboard/src/index.css، والخطوط نفسها من Google Fonts
| (هون بنقدر — على عكس الإيميل).
|
--}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no">

    <title>Email verification &middot; Onset Way</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500&family=Lora:wght@400;500&display=swap"
        rel="stylesheet"
    >

    <style>
        :root {
            --ivory: #EBE4D8;
            --sand-50: #F4EFE6;
            --line: #D5CAB6;
            --taupe: #BFAE9D;
            --greige: #7A7062;
            --muted: #544A3C;
            --ink: #1F1B16;

            --mocha: #8F7561;
            --mocha-dark: #755E4C;

            --success: #566B59;
            --warning: #8A6A33;
            --danger: #A35B4F;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;

            background-color: var(--ivory);
            color: var(--ink);

            font-family: 'Lora', Georgia, serif;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 40px 20px;
        }

        /*
        |------------------------------------------------------------------
        | Brand
        |------------------------------------------------------------------
        */

        .brand {
            text-align: center;
            margin-bottom: 26px;
        }

        .brand img {
            width: 54px;
            height: 54px;
            display: block;
            margin: 0 auto 14px auto;
        }

        .brand-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 23px;
            letter-spacing: 8px;
            color: var(--ink);
        }

        .brand-tagline {
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: var(--greige);
            padding-top: 8px;
        }

        /*
        |------------------------------------------------------------------
        | Card
        |------------------------------------------------------------------
        */

        .card {
            width: 100%;
            max-width: 500px;

            background-color: #FFFFFF;
            border: 1px solid var(--line);
            border-radius: 16px;

            overflow: hidden;
        }

        .content {
            padding: 40px 38px 34px;
            text-align: center;
        }

        /*
        | دائرة الحالة. النبرة محمولة بالأيقونة والنص مش باللون وحده
        | — اللون لحاله ما بينقرأ لأصحاب عمى الألوان.
        */
        .status-icon {
            width: 72px;
            height: 72px;
            margin: 0 auto 24px;

            border-radius: 50%;
            border: 1px solid var(--line);
            background-color: var(--sand-50);

            display: flex;
            align-items: center;
            justify-content: center;
        }

        .status-icon svg {
            width: 30px;
            height: 30px;
        }

        .tone-success svg { stroke: var(--success); }
        .tone-neutral svg { stroke: var(--greige); }
        .tone-warning svg { stroke: var(--warning); }
        .tone-danger  svg { stroke: var(--danger); }

        h1 {
            margin: 0 0 14px;

            font-family: 'Playfair Display', Georgia, serif;
            font-size: 27px;
            font-weight: 400;
            line-height: 1.25;

            color: var(--ink);
        }

        .description {
            margin: 0;

            font-size: 14.5px;
            line-height: 1.8;

            color: var(--muted);
        }

        .note {
            margin-top: 22px;
            padding: 13px 18px;

            background-color: var(--sand-50);
            border: 1px solid var(--line);
            border-radius: 10px;

            font-size: 12.5px;
            line-height: 1.6;

            color: var(--muted);
        }

        /*
        |------------------------------------------------------------------
        | Action
        |------------------------------------------------------------------
        */

        .action {
            display: block;
            margin-top: 28px;
            padding: 16px 0;

            background-color: var(--mocha);
            border-radius: 12px;

            font-family: 'Lora', Georgia, serif;
            font-size: 13px;
            letter-spacing: 2.6px;
            text-transform: uppercase;

            color: #FFFFFF;
            text-decoration: none;

            transition: background-color 0.2s ease;
        }

        .action:hover {
            background-color: var(--mocha-dark);
        }

        .action:focus-visible {
            outline: 2px solid var(--mocha);
            outline-offset: 3px;
        }

        .divider {
            height: 1px;
            margin: 28px 0 18px;
            background-color: var(--line);
        }

        .footnote {
            font-size: 12px;
            line-height: 1.7;
            color: var(--greige);
        }

        .footer {
            padding: 18px 24px;

            background-color: var(--sand-50);
            border-top: 1px solid var(--line);

            text-align: center;
            font-size: 11px;
            color: var(--greige);
        }

        @media (max-width: 520px) {
            body { padding: 28px 16px; }
            .content { padding: 34px 24px 30px; }
            .brand-name { font-size: 20px; letter-spacing: 6px; }
            h1 { font-size: 23px; }
        }
    </style>
</head>

<body>

<div>

    <div class="brand">
        <img src="{{ asset('images/onsetway-icon.png') }}" alt="">
        <div class="brand-name">ONSET&nbsp;WAY</div>
        <div class="brand-tagline">Business Platform</div>
    </div>

    <div class="card">
        <div class="content">

            @php
                /*
                | وجهة الزر: شاشة الدخول، مش صفحة الخطط مباشرة.
                |
                | التحقق بيصير في متصفح بلا جلسة — المستخدم ضغط رابط من
                | بريده، ما سجّل دخول. رميه على صفحة خطط بيطلب منه
                | يسجّل دخول قبل ما يقدر يطلب أي خطة، فبنوصّله لهناك
                | من البداية بدل خطوة زيادة.
                |
                | FRONTEND_URL في .env. لو مش مضبوط بيوقع على
                | http://localhost:3000 — منفذ غلط، فالزر ما بيشتغل.
                */
                $signInUrl = rtrim(config('app.frontend_url'), '/') . '/login';
            @endphp


            {{-- ------------------------------------------------ VERIFIED --}}
            @if($status === 'verified')

                <div class="status-icon tone-success">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="m8 12.4 2.6 2.6L16 9.6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>

                <h1>Your email is verified</h1>

                <p class="description">
                    Thanks for confirming your address. Your Onset Way account is
                    ready &mdash; sign in to choose a plan.
                </p>

                <a class="action" href="{{ $signInUrl }}">Sign in to choose your plan &nbsp;&rarr;</a>


            {{-- ------------------------------------- ALREADY VERIFIED --}}
            @elseif($status === 'already_verified')

                <div class="status-icon tone-neutral">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="m8 12.4 2.6 2.6L16 9.6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>

                <h1>Already verified</h1>

                <p class="description">
                    This address was confirmed earlier, so there is nothing left to do here.
                </p>

                <div class="note">
                    A verification link works only once.
                </div>

                <a class="action" href="{{ $signInUrl }}">Sign in &nbsp;&rarr;</a>


            {{-- ------------------------------------------------- EXPIRED --}}
            @elseif($status === 'expired')

                <div class="status-icon tone-warning">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7.5V12l3 2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>

                <h1>This link has expired</h1>

                <p class="description">
                    Verification links stay valid for 24 hours. This one is past that,
                    so it can no longer confirm your address.
                </p>

                {{--
                  ما في نقطة "إعادة إرسال" في الباك إند لحد الآن، فما
                  منحط زر بيوعد بإشي مش موجود. لما تنضاف، الزر بينحط هون.

                  وكانت الملاحظة بتقول "سجّل دخول من موقع التسجيل عشان
                  يوصلك رابط جديد" — والاثنان ما بينفعوا: الدخول محجوب
                  لحد التحقق، والتسجيل من جديد بنفس البريد بيرفضه شرط
                  unique. الحساب موجود بس غير مؤكّد، فالمخرج الوحيد
                  الحقيقي هو الدعم.
                --}}
                <div class="note">
                    Reply to your verification email and we will send you a new link.
                </div>


            {{-- ------------------------------------------------- INVALID --}}
            @else

                <div class="status-icon tone-danger">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="m9.2 9.2 5.6 5.6m0-5.6-5.6 5.6" stroke-linecap="round" />
                    </svg>
                </div>

                <h1>This link isn&rsquo;t valid</h1>

                <p class="description">
                    We could not match this link to an account. It may have been
                    copied incompletely, or the account was removed.
                </p>

                <div class="note">
                    Check that you opened the full link from your verification email.
                </div>

            @endif


            <div class="divider"></div>

            <div class="footnote">
                Need a hand? Reply to the verification email and our team will help.
            </div>

        </div>

        <div class="footer">
            &copy; {{ date('Y') }} Onset Way. All rights reserved.
        </div>
    </div>

</div>

</body>

</html>
