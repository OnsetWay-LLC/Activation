<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Shared\Services\MailConfigurationService;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Event;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
   public function boot(): void
{
    Event::listen(
        NotificationSending::class,
        function (NotificationSending $event): void {
            if ($event->channel !== 'mail') {
                return;
            }

            app(MailConfigurationService::class)->apply();
        }
    );

}
}
