<?php

namespace App\Console\Commands;

use App\Shared\Services\SubscriptionChangeService;
use Illuminate\Console\Command;

/* تخفيضات الخطة اللي وصل موعدها (آخر الفترة المدفوعة) ← الحدود الجديدة + إيقاف الزايد. */
class ApplySubscriptionChanges extends Command
{
    protected $signature = 'subscriptions:apply-changes';

    protected $description = 'تطبيق تخفيضات الخطة المستحقة وإيقاف اليوزرز/الفروع/المستودعات الزايدة';

    public function handle(SubscriptionChangeService $changes): int
    {
        $this->line('Applied ' . $changes->applyDueChanges() . ' plan changes.');

        return self::SUCCESS;
    }
}
