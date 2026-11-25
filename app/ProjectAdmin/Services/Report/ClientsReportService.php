<?php

namespace App\ProjectAdmin\Services\Report;

use App\Models\RegistrationUser;
use Carbon\Carbon;

class ClientsReportService
{
    public function generateData(array $filters): array
    {
        $fromDate = Carbon::parse(
            $filters['from_date']
        )->startOfDay();

        $toDate = Carbon::parse(
            $filters['to_date']
        )->endOfDay();

        $groupBy = $filters['group_by'] ?? 'month';

        /*
        |--------------------------------------------------------------------------
        | Base Query
        |--------------------------------------------------------------------------
        */

        $baseQuery = RegistrationUser::query()
            ->whereBetween(
                'created_at',
                [
                    $fromDate,
                    $toDate,
                ]
            )

            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {

                    $query->where(
                        function ($query) use ($search) {

                            $query
                                ->where(
                                    'name',
                                    'ilike',
                                    "%{$search}%"
                                )

                                ->orWhere(
                                    'email',
                                    'ilike',
                                    "%{$search}%"
                                )

                                ->orWhere(
                                    'phone',
                                    'ilike',
                                    "%{$search}%"
                                );
                        }
                    );
                }
            );

        /*
        |--------------------------------------------------------------------------
        | Summary
        |--------------------------------------------------------------------------
        */

        $totalClients = (clone $baseQuery)->count();

        /*
        |--------------------------------------------------------------------------
        | Grouping
        |--------------------------------------------------------------------------
        */

        $dateUnit = match ($groupBy) {
            'day' => 'day',
            'year' => 'year',
            default => 'month',
        };

        $groupedClients = (clone $baseQuery)
            ->selectRaw(
                "DATE_TRUNC('{$dateUnit}', created_at) AS period"
            )
            ->selectRaw(
                'COUNT(*) AS total'
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->map(function ($row) use ($groupBy) {

                $period = Carbon::parse(
                    $row->period
                );

                return [
                    'period' => match ($groupBy) {
                        'day' =>
                            $period->format('d M Y'),

                        'year' =>
                            $period->format('Y'),

                        default =>
                            $period->format('M Y'),
                    },

                    'total' =>
                        (int) $row->total,
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | Client Details
        |--------------------------------------------------------------------------
        */

        $clients = (clone $baseQuery)
            ->select([
                'id',
                'name',
                'email',
                'phone',
                'created_at',
            ])
            ->orderBy('created_at')
            ->get();

        return [
            'filters' => [
                'from_date' =>
                    $fromDate->format('Y-m-d'),

                'to_date' =>
                    $toDate->format('Y-m-d'),

                'group_by' =>
                    $groupBy,

                'search' =>
                    $filters['search'] ?? null,
            ],

            'summary' => [
                'total_clients' =>
                    $totalClients,
            ],

            'grouped_clients' =>
                $groupedClients,

            'clients' =>
                $clients,

            'generated_at' =>
                now(),
        ];
    }
}