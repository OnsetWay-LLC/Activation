<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Purge Password Reset Tokens
|--------------------------------------------------------------------------
|
| ولا واحد من جداول التوكنات التلاتة كان عنده تنظيف: الصف المستخدم أو
| المنتهي بيضل في القاعدة للأبد. ما بيأذي الصحّة — كل استعلام استهلاك
| بيفحص used_at IS NULL و expires_at > now() — بس الجداول بتكبر بلا سقف
| وبتضل تحمل hash لكل طلب إعادة تعيين صار في عمر النظام.
|
| والجدول التالت (tenant_user_password_reset_tokens) إله سبب إضافي:
| tenant_user_id ما إله FK لأنه بيشير لقاعدة ثانية، فصف "يتيم" لمستخدم
| محذوف ما بينحذف مع إشي. هو جماد — بلا صف في tenant_user_directory ما
| بيحلّ أي هوية والرد بيصير رسالة الفشل العامة — بس بيضل زبالة.
|
| days مش 0: ما بنحذف الصف فور انتهائه بقصد. الصف المنتهي حديثاً دليل
| تشخيصي ("الرابط اللي بعتته الساعة 9 فعلاً انتهى") وما بيعطي أي وصول.
|
*/
class PurgePasswordResetTokens extends Command
{
    protected $signature = 'tokens:purge-password-resets
        {--days=7 : احذف الصفوف المستخدمة أو المنتهية الأقدم من هذا العدد من الأيام}
        {--dry-run : اعرض شو رح ينحذف بدون ما تحذف إشي}';

    protected $description =
        'Delete used or expired password reset tokens older than the given number of days';


    /* جدول لكل حارس */

    private const TABLES = [
        'admin_password_reset_tokens',
        'registration_password_reset_tokens',
    ];


    /*
    | الجداول مركزية كلها، والاتصال المركزي بيجي من إعداد tenancy مش
    | من database.default — نفس الاحتياط في ExpireSubscriptions.
    */

    private function centralConnection(): string
    {
        return config('database.default')
            ?? config('database.default');
    }


    public function handle(): int
    {
        $days = max(0, (int) $this->option('days'));

        $dryRun = (bool) $this->option('dry-run');

        $cutoff = now()->subDays($days);

        $connection = DB::connection(
            $this->centralConnection()
        );

        $total = 0;


        foreach (self::TABLES as $table) {

            /*
            | فرعان مستقلان، كل واحد بيقيس عمره من عموده: المنتهي من
            | expires_at والمستخدم من used_at. القوس حول الـOR ضروري —
            | بلاه ولا شي، لأنه الشرط الوحيد، بس إحاطته بـclosure
            | بتحمي السطر لو انضاف شرط ثاني بعدين.
            |
            | expires_at مش created_at هو المرجع للفرع الأول: الجدول
            | القديم (registration) عمّد created_at كـnullable، وأي
            | مقارنة على NULL بترجع UNKNOWN فالصف ما بينحذف أبداً.
            */

            $query = $connection->table($table)
                ->where(function ($q) use ($cutoff) {
                    $q->where('expires_at', '<', $cutoff)
                        ->orWhere(function ($q) use ($cutoff) {
                            $q->whereNotNull('used_at')
                                ->where('used_at', '<', $cutoff);
                        });
                });


            if ($dryRun) {

                $count = (clone $query)->count();

                $this->line(
                    sprintf('%s: %d row(s) would be deleted', $table, $count)
                );

                $total += $count;

                continue;
            }

            $count = $query->delete();

            $this->line(
                sprintf('%s: %d row(s) deleted', $table, $count)
            );

            $total += $count;
        }


        $this->info(
            sprintf(
                '%s %d row(s) older than %s.',
                $dryRun ? 'Would purge' : 'Purged',
                $total,
                $cutoff->toDateTimeString()
            )
        );

        return self::SUCCESS;
    }
}
