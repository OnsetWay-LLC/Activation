<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Plan;

class PurgeOldDeletedPlans extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:purge-old-deleted-plans';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle(): int
{
    Plan::onlyTrashed()
        ->where('deleted_at', '<=', now()->subYears(2))
        ->chunkById(500, function ($plans) {
            foreach ($plans as $plan) {
                $plan->forceDelete();
            }
        });

    return self::SUCCESS;
}
}
