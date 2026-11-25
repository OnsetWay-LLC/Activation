<?php

namespace App\ProjectAdmin\Controllers\Report;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Report\GeneratePlansPerformanceReportRequest;
use App\ProjectAdmin\Services\Report\PlansPerformanceReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PlansPerformanceReportController extends Controller
{
    public function __construct(
        private readonly PlansPerformanceReportService $plansPerformanceReportService
    ) {
    }

    public function generate(
        GeneratePlansPerformanceReportRequest $request
    ): Response|JsonResponse {

        $data =
            $this->plansPerformanceReportService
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
            'reports.plans-performance-report',
            $data
        )->setPaper(
            'a4',
            'landscape'
        );

        $fileName =
            'plans-performance-report-'
            . $data['filters']['from_date']
            . '-to-'
            . $data['filters']['to_date']
            . '.pdf';

        return $pdf->download(
            $fileName
        );
    }
}