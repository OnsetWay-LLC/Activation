<?php

namespace App\Jobs;

use App\Models\SubscriptionActivation;
use App\Models\Tenant;
use App\Shared\Services\TenantProvisioningService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

/*
| تجهيز المستأجر عند المنتج — بالطابور دايماً (طلب HTTP للمنتج ممكن يطوّل).
| 3 محاولات بفاصل متصاعد؛ بعدها التفعيل بيصير failed والأدمن بيعيد من اللوحة.
*/
class ProvisionTenantJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public readonly int $activationId)
    {
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('provision-tenant-' . $this->activationId))
                ->releaseAfter(60)
                ->expireAfter(1800),
        ];
    }

    public function handle(TenantProvisioningService $provisioning): void
    {
        $provisioning->provision(SubscriptionActivation::query()->findOrFail($this->activationId));
    }

    public function failed(?Throwable $exception): void
    {
        $activation = SubscriptionActivation::query()->with('subscription')->find($this->activationId);

        if ($activation === null || $activation->status === 'completed') {
            return;
        }

        $activation->update([
            'status' => 'failed',
            'failure_reason' => $exception?->getMessage() ?? $activation->failure_reason,
        ]);

        Tenant::query()
            ->where('data->subscription_id', (int) $activation->subscription_id)
            ->where('status', Tenant::STATUS_PROVISIONING)
            ->update(['status' => 'failed']);
    }
}
