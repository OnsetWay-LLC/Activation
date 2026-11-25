<?php

namespace App\Console\Commands;

use App\Models\SubscriptionActivation;
use App\Models\Tenant;
use App\Shared\Services\AuditLogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Reap Stuck Activations
|--------------------------------------------------------------------------
|
| ActivationController بيعلّم التفعيل 'processing' وبيرسل
| ProvisionTenantJob. لو ضاع الـ job — worker انقتل، الطابور
| انمسح، Redis فقد السجل — فـ failed() ما بتشتغل أبداً، وولا إشي
| بيكتب 'failed'.
|
| النتيجة: التفعيل بيضل 'processing' للأبد، والـ tenant بيضل
| 'provisioning'، والاشتراك بيضل 'pending_activation'. وما في مخرج:
| ActivationService::generate بيرمي 409 لأن الحالة 'processing'،
| وراوتات الأدمن كلها GET. الحل الوحيد كان SQL يدوي.
|
| هذا الأمر بيكسر العلوق: بيحوّل التفعيلات الواقفة من زمان لـ 'failed'
| فيقدر الأدمن يعيد توليد الرابط، وبيرجّع الـ tenant المرافق لـ 'failed'
| كمان عشان الشاشتين يتفقوا.
|
*/

class ReapStuckActivations extends Command
{
    protected $signature = 'activations:reap-stuck
        {--minutes=30 : كم دقيقة لازم يظل التفعيل processing قبل ما نعتبره عالق}
        {--dry-run : اعرض شو رح ينعمل بدون ما تكتب إشي}';

    protected $description =
        'Mark activations wedged in processing as failed so they can be regenerated';


    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
        parent::__construct();
    }


    /*
    | نفس سبب centralConnection() في SalonProvisioningService: الموديلات
    | بتكتب على الاتصال المركزي من الإعداد، فلو فتحنا الترانزاكشن على
    | database.default ممكن يكونوا اتصالين مختلفين وتضيع الذرّية بصمت.
    */

    private function centralConnection(): string
    {
        return config('database.default')
            ?? config('database.default');
    }


    public function handle(): int
    {
        $minutes = (int) $this->option('minutes');

        if ($minutes < 1) {
            $this->error('--minutes must be at least 1.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        $cutoff = now()->subMinutes($minutes);


        /*
        | used_at هو وقت ما ضغط الزبون الرابط وانقلبت الحالة لـ processing.
        | بنقيس عليه، وبنقبل null كحالة شاذة نعتمد فيها على updated_at.
        */

        $stuck = SubscriptionActivation::query()
            ->where('status', 'processing')

            /*
            | لو الاشتراك ما عاد pending_activation، يعني provisioning نجح
            | فعلاً (الخطوة 8 بتحوّله لـ active) وصف التفعيل بس تأخر يتسكّر.
            | إعدامه هون بيصنع تناقض: صالون شغّال وتفعيله 'failed'.
            */
            ->whereHas(
                'subscription',
                fn ($query) =>
                    $query->where('status', 'pending_activation')
            )

            ->where(
                function ($query) use ($cutoff) {

                    $query
                        ->where('used_at', '<=', $cutoff)
                        ->orWhere(
                            function ($query) use ($cutoff) {

                                $query
                                    ->whereNull('used_at')
                                    ->where('updated_at', '<=', $cutoff);
                            }
                        );
                }
            )
            ->orderBy('id')
            ->get();


        if ($stuck->isEmpty()) {
            $this->info('No stuck activations.');

            return self::SUCCESS;
        }


        $this->warn(
            $stuck->count() . ' activation(s) wedged in processing for over '
            . $minutes . ' minute(s).'
        );


        $reaped = 0;

        foreach ($stuck as $activation) {

            $this->line(
                '  activation #' . $activation->id
                . '  subscription=' . $activation->subscription_id
                . '  since=' . ($activation->used_at ?? $activation->updated_at)
            );

            if ($dryRun) {
                continue;
            }

            DB::connection($this->centralConnection())->transaction(
                function () use ($activation, $minutes, &$reaped) {

                /*
                | كتابة مشروطة، مش عمياء. بين الـ SELECT فوق وهاي اللحظة
                | ممكن يكون الـ job خلص وحوّل الصف لـ 'completed' — وقتها
                | بندهس نجاح ونكتب فشل ما إله رجعة. الشرط على 'processing'
                | بيخلّي السباق ينتهي بلا ضرر.
                */

                $affected = SubscriptionActivation::query()
                    ->whereKey($activation->id)
                    ->where('status', 'processing')
                    ->update([

                        'status' =>
                            'failed',

                        'failure_reason' =>
                            'Provisioning never reported back within '
                            . $minutes
                            . ' minutes; the queue job was lost. '
                            . 'Regenerate the activation link to retry.',

                        'updated_at' =>
                            now(),
                    ]);


                if ($affected === 0) {
                    $this->line('    skipped — no longer processing');

                    return;
                }


                /*
                | الـ tenant المرافق — إن وُجد — لازم يوافق التفعيل، وإلا
                | شاشة الصالونات بتوري 'provisioning' لتفعيل فاشل.
                | الشرط على 'provisioning' بيمنعنا نمس tenant نجح فعلاً.
                */

                Tenant::query()
                    ->where(
                        'code',
                        'SAL-' . str_pad(
                            (string) $activation->subscription_id,
                            6,
                            '0',
                            STR_PAD_LEFT
                        )
                    )
                    ->where('status', 'provisioning')
                    ->update([
                        'status' =>
                            'failed',
                    ]);


                $this->auditLogService->log(
                    actionKey: 'activations.reaped',
                    entityType: 'activation',
                    entityId: $activation->id,
                    oldValues: [
                        'status' =>
                            'processing',
                    ],
                    newValues: [
                        'status' =>
                            'failed',
                    ]
                );

                    $reaped++;
                }
            );
        }


        if ($dryRun) {
            $this->info('Dry run — nothing was written.');

            return self::SUCCESS;
        }

        $this->info($reaped . ' activation(s) marked failed and now regenerable.');

        return self::SUCCESS;
    }
}
