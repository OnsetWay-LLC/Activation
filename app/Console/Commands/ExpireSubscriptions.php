<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\Tenant;
use App\Shared\Services\AuditLogService;
use App\Shared\Services\Integration\WebhookDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Expire Subscriptions
|--------------------------------------------------------------------------
|
| migration الاشتراكات بيوثّق 'expired' كحالة مقصودة، وقوائم الفلترة
| بتقبلها، والتقارير بتعدّها — بس ولا سطر في النظام كان بيكتبها.
|
| فكان نفس الاشتراك يطلع "expired" في شاشة التقارير (لأنها بتشتقها من
| expires_at) و"active" في شاشة القائمة (لأنها بتقرأ العمود)، وفلترة
| القائمة بـ status=expired بترجّع صفر بالضبط للاشتراكات اللي التقرير
| حكى عنها منتهية.
|
| هذا الأمر بيخلّي العمود يوافق الواقع.
|
| ملاحظة مقصودة: ما بنلمس حالة الـ tenant. إيقاف الصالون عند انتهاء
| الاشتراك قرار منتج منفصل — ولسه ما في middleware بيفحص حالة الـ tenant
| أصلاً، فتغيير حالته ما رح يمنع أي وصول، بس رح يشوّش الشاشات.
|
*/

class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire
        {--dry-run : اعرض شو رح ينعمل بدون ما تكتب إشي}';

    protected $description =
        'Move active subscriptions whose expires_at has passed into the expired state';


    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly WebhookDispatcher $webhooks
    ) {
        parent::__construct();
    }


    /*
    | الموديلات بتكتب على الاتصال المركزي من الإعداد، مش على
    | database.default — فالترانزاكشن لازم تُفتح على نفسه.
    */

    private function centralConnection(): string
    {
        return config('database.default')
            ?? config('database.default');
    }


    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $due = Subscription::query()
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->get();


        if ($due->isEmpty()) {
            $this->info('No subscriptions due for expiry.');

            return self::SUCCESS;
        }


        $this->warn($due->count() . ' subscription(s) past expires_at.');

        $expired = 0;

        foreach ($due as $subscription) {

            $this->line(
                '  subscription #' . $subscription->id
                . '  tenant=' . ($subscription->tenant_id ?? '-')
                . '  expired_at=' . $subscription->expires_at
            );

            if ($dryRun) {
                continue;
            }

            DB::connection($this->centralConnection())->transaction(
                function () use ($subscription, &$expired) {

                $subscription->update([
                    'status' =>
                        'expired',
                ]);

                $this->auditLogService->log(
                    actionKey: 'subscriptions.expired',
                    entityType: 'subscription',
                    entityId: $subscription->id,
                    oldValues: [
                        'status' =>
                            'active',
                    ],
                    newValues: [
                        'status' =>
                            'expired',

                        'expires_at' =>
                            (string) $subscription->expires_at,
                    ]
                );

                    $expired++;
                }
            );

            /* المنتج بيقفل/بيقيّد حسب سياسته — الترخيص المرفق حالته expired. */
            $tenant = $subscription->tenant_id ? Tenant::query()->find($subscription->tenant_id) : null;
            if ($tenant !== null) {
                $this->webhooks->dispatch($tenant, 'subscription.expired', [
                    'subscription_id' => (int) $subscription->id,
                    'expired_at' => $subscription->expires_at?->toIso8601String(),
                ]);
            }
        }


        if ($dryRun) {
            $this->info('Dry run — nothing was written.');

            return self::SUCCESS;
        }

        $this->info($expired . ' subscription(s) marked expired.');

        return self::SUCCESS;
    }
}
