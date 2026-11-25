<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use App\Shared\Services\Integration\WebhookDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/* محاولة وحدة؛ إعادة المحاولات بيتولاها webhooks:retry حسب next_attempt_at. */
class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public readonly int $deliveryId)
    {
    }

    public function handle(WebhookDispatcher $dispatcher): void
    {
        $delivery = WebhookDelivery::query()->find($this->deliveryId);

        if ($delivery !== null && $delivery->status === WebhookDelivery::STATUS_PENDING) {
            $dispatcher->deliver($delivery);
        }
    }
}
