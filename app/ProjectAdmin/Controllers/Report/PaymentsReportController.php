<?php

namespace App\ProjectAdmin\Controllers\Report;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Report\GeneratePaymentsReportRequest;
use App\ProjectAdmin\Services\Report\PaymentsReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PaymentsReportController extends Controller
{
    public function __construct(
        private readonly PaymentsReportService $paymentsReportService
    ) {
    }

    public function generate(
        GeneratePaymentsReportRequest $request
    ): Response|JsonResponse {

        $data =
            $this->paymentsReportService
                ->generateData(
                    $request->validated()
                );

        /*
        |--------------------------------------------------------------------------
        | PDF or JSON
        |--------------------------------------------------------------------------
        |
        | الافتراضي PDF زي ما كان — أي عميل قائم ما بيتأثّر.
        |
        | format=json بترجّع نفس المصفوفة اللي بتتغذّى عليها قوالب
        | الـPDF، بلا أي تحويل. يعني اللوحة بتعرض نفس أرقام الملف
        | بالضبط، وما في احتمال تختلف نسخة الشاشة عن نسخة الـPDF.
        |
        */
        if ($request->query('format') === 'json') {
            return response()->json([
                'data' => $data,
            ]);
        }

        $pdf = Pdf::loadView(
            'reports.payments-report',
            $data
        )->setPaper(
            'a4',
            'landscape'
        );

        $fileName =
            'payments-report-'
            . $data['filters']['from_date']
            . '-to-'
            . $data['filters']['to_date']
            . '.pdf';

        return $pdf->download(
            $fileName
        );
    }
}