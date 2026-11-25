{{--
|--------------------------------------------------------------------------
| Report Layout
|--------------------------------------------------------------------------
|
| قالب واحد لكل التقارير الستة. كانت كل واحدة ملف مستقل فيه نسخته
| من نفس الـ230 سطر CSS — ستة ملفات بين 1000 و1300 سطر، وأي تغيير
| في الهوية لازم يتكرر ستة مرات ومحلّ ما ينسى مرة.
|
| اللوحة هي لوحة Velora الحالية، نفس قيم dashboard/src/index.css:
|
|   ivory #EBE4D8 · sand-50 #F4EFE6 · sand #DED4C3 · line #D5CAB6
|   taupe #BFAE9D · greige  #7A7062 · muted #544A3C · ink  #1F1B16
|   mocha #8F7561 · success #566B59 · warning #8A6A33 · danger #A35B4F
|
| قيود DomPDF اللي شكّلت البناء:
|   · ما في flex ولا grid — كل تخطيط بجداول.
|   · الخطوط محصورة بالمدمجة: DejaVu Sans للبيانات (تغطية Unicode
|     كاملة) و Times للعناوين كأقرب بديل لـPlayfair.
|   · الصورة Base64 مش asset() — DomPDF ما بيعمل طلبات HTTP، وهاد
|     بيتفادى مشاكل الدومين مع tenancy كمان.
|
| الاستعمال:
|   @extends('reports.partials.layout', ['reportTitle' => 'Revenue Report'])
|   @section('content') ... @endsection
|
--}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <title>{{ $reportTitle }}</title>

    <style>
        @page {
            margin: 26px 28px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;

            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            line-height: 1.55;

            color: #544A3C;
            background-color: #FFFFFF;
        }

        /*
        |------------------------------------------------------------------
        | Header
        |------------------------------------------------------------------
        */

        .header {
            width: 100%;
            border-collapse: collapse;
        }

        .header td {
            vertical-align: middle;
            padding: 0;
        }

        .logo {
            width: 42px;
            height: 42px;
            display: block;
        }

        .brand-title {
            font-family: "Times New Roman", Times, serif;
            font-size: 16px;
            letter-spacing: 4px;
            color: #1F1B16;
        }

        .brand-subtitle {
            margin-top: 3px;
            font-size: 7px;
            letter-spacing: 2.4px;
            color: #7A7062;
        }

        .report-title {
            font-family: "Times New Roman", Times, serif;
            font-size: 20px;
            text-align: right;
            color: #1F1B16;
        }

        .report-period {
            margin-top: 3px;
            font-size: 8.5px;
            text-align: right;
            color: #7A7062;
        }

        .rule {
            height: 1.5px;
            background-color: #8F7561;
            margin: 12px 0 18px 0;
            font-size: 0;
            line-height: 0;
        }

        /*
        |------------------------------------------------------------------
        | Filter strip
        |------------------------------------------------------------------
        */

        .filters {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        .filters td {
            padding: 9px 12px;
            background-color: #F4EFE6;
            border: 1px solid #D5CAB6;
        }

        .filter-label,
        .label,
        .summary-label {
            font-size: 7.5px;
            letter-spacing: 1.4px;
            color: #7A7062;
        }

        .filter-value,
        .value {
            margin-top: 3px;
            font-size: 10.5px;
            color: #1F1B16;
        }

        /*
        |------------------------------------------------------------------
        | Summary cards
        |------------------------------------------------------------------
        */

        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
        }

        .summary td {
            vertical-align: top;
        }

        .summary-card {
            border: 1px solid #D5CAB6;
            background-color: #FFFFFF;
            padding: 13px 14px;
        }

        .summary-gap {
            border: none;
            background: none;
            padding: 0;
        }

        .summary-value {
            margin-top: 4px;
            font-family: "Times New Roman", Times, serif;
            font-size: 21px;
            color: #1F1B16;
        }

        .summary-value-small {
            margin-top: 5px;
            font-size: 12px;
            color: #1F1B16;
        }

        /*
        |------------------------------------------------------------------
        | Sections and tables
        |------------------------------------------------------------------
        */

        .section-title {
            margin: 0 0 9px 0;
            padding-left: 9px;
            border-left: 3px solid #8F7561;

            font-family: "Times New Roman", Times, serif;
            font-size: 13px;
            color: #1F1B16;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
        }

        .data-table thead th {
            padding: 7px 9px;

            background-color: #F4EFE6;
            border: 1px solid #D5CAB6;

            font-size: 7.5px;
            letter-spacing: 1.2px;
            font-weight: normal;
            text-align: left;

            color: #7A7062;
        }

        .data-table tbody td {
            padding: 6px 9px;
            border: 1px solid #E4DCCC;
            font-size: 9px;
            color: #1F1B16;
            vertical-align: middle;
        }

        .data-table tbody tr:nth-child(even) td {
            background-color: #FAF7F1;
        }

        .muted {
            color: #7A7062;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .empty {
            padding: 24px !important;
            text-align: center;
            color: #7A7062;
            font-size: 9.5px;
        }

        /*
        |------------------------------------------------------------------
        | Status words
        |------------------------------------------------------------------
        |
        | نص ملوّن مش شارات بخلفية: DomPDF بيتعامل مع padding على
        | الـinline بشكل غير متوقّع داخل خلايا الجدول، والنتيجة
        | بتطلع مقصوصة. اللون مع النص الصريح بيوصل نفس المعنى.
        |
        */

        .status-paid,
        .status-completed,
        .status-active,
        .active {
            color: #566B59;
        }

        .status-pending,
        .status-processing,
        .status-expiring {
            color: #8A6A33;
        }

        .status-rejected,
        .status-failed {
            color: #A35B4F;
        }

        .status-default,
        .status-expired,
        .status-neutral,
        .inactive {
            color: #7A7062;
        }

        /*
        |------------------------------------------------------------------
        | Highlight box (plans performance)
        |------------------------------------------------------------------
        */

        .highlight-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
        }

        .highlight {
            border: 1px solid #D5CAB6;
            background-color: #F4EFE6;
            padding: 13px 14px;
        }

        .highlight-label {
            font-size: 7.5px;
            letter-spacing: 1.4px;
            color: #7A7062;
        }

        .highlight-name {
            margin-top: 4px;
            font-family: "Times New Roman", Times, serif;
            font-size: 14px;
            color: #1F1B16;
        }

        .highlight-value {
            margin-top: 2px;
            font-size: 10px;
            color: #544A3C;
        }

        /*
        |------------------------------------------------------------------
        | Footer
        |------------------------------------------------------------------
        */

        .footer {
            margin-top: 6px;
            padding-top: 9px;
            border-top: 1px solid #D5CAB6;
            font-size: 7.5px;
            color: #7A7062;
        }

        .footer table {
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>

<body>

@php
    /*
    | الشعار Base64 — DomPDF ما بيعمل طلبات HTTP، فـasset() بتفشل
    | بصمت وبيطلع التقرير بلا شعار.
    */
    $logoPath = public_path('images/onsetway-icon.png');

    $logoBase64 = file_exists($logoPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
        : null;
@endphp


<table class="header" cellpadding="0" cellspacing="0">
    <tr>
        <td width="54">
            @if ($logoBase64)
                <img src="{{ $logoBase64 }}" class="logo" width="42" height="42" alt="">
            @endif
        </td>

        <td>
            <div class="brand-title">ONSET WAY</div>
            <div class="brand-subtitle">ACTIVATION PLATFORM</div>
        </td>

        <td>
            <div class="report-title">{{ $reportTitle }}</div>

            <div class="report-period">
                {{ \Carbon\Carbon::parse($filters['from_date'])->format('d M Y') }}
                &nbsp;&ndash;&nbsp;
                {{ \Carbon\Carbon::parse($filters['to_date'])->format('d M Y') }}
            </div>
        </td>
    </tr>
</table>

<div class="rule"></div>


@yield('content')


<div class="footer">
    <table>
        <tr>
            <td width="50%">
                Onset Way &nbsp;&middot;&nbsp; Confidential
            </td>

            <td width="50%" class="text-right">
                Generated {{ $generated_at->format('d M Y · H:i') }}
            </td>
        </tr>
    </table>
</div>

</body>

</html>
