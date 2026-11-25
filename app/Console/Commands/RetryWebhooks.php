<?php

namespace App\Console\Commands;

use App\Models\WebhookDelivery;
use App\Shared\Services\Integration\WebhookDispatcher;
use Illuminate\Console\Command;

/* أحداث المنتجات المعلّقة اللي حان وقت إعادتها (مهلة متصاعدة، سقف 10 محاولات). */
class RetryWebhooks extends Command
{
    protected $signature = 'webhooks:retry {--limit=100}';

    protected $description = 'Retry pending product webhook deliveries that are due.';

    public function handle(WebhookDispatcher $dispatcher): int
    {
        $due = WebhookDelivery::query()
            ->where('status', WebhookDelivery::STATUS_PENDING)
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        $ok = 0;
        foreach ($due as $delivery) {
            $ok += $dispatcher->deliver($delivery) ? 1 : 0;
        }

        $this->info("Delivered {$ok} of {$due->count()} due webhook(s).");

        return self::SUCCESS;
    }
}
