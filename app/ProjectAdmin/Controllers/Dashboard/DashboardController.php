<?php

namespace App\ProjectAdmin\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Resources\Dashboard\DashboardOverviewResource;
use App\ProjectAdmin\Services\Dashboard\DashboardService;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {
    }

    public function overview(): DashboardOverviewResource
    {
        $overview =
            $this->dashboardService
                ->overview();

        return new DashboardOverviewResource(
            $overview
        );
    }
}