<?php

namespace App\ProjectAdmin\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardOverviewResource extends JsonResource
{
    public function toArray(
        Request $request
    ): array {
        return [
            'summary' =>
                $this->resource['summary'],

            'subscription_status' =>
                $this->resource[
                    'subscription_status'
                ],

            'tenants_overview' =>
                $this->resource[
                    'tenants_overview'
                ],

            'revenue_overview' =>
                $this->resource[
                    'revenue_overview'
                ],

            'recent_activities' =>
                $this->resource[
                    'recent_activities'
                ],
        ];
    }
}