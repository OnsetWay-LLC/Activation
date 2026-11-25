<?php

namespace App\Shared\Services\Integration;

use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| اختيار «مين بيضل» عند التخفيض
|--------------------------------------------------------------------------
|
| خدمة التفعيل ما بتعرف مستخدمي المنتج ولا فروعه. المنتج بيبعت:
|   usage  { users, branches, warehouses }   الاستعمال الحالي عنده
|   keep   { users: [ids], branches: [ids] } المعرّفات اللي بتضل فعّالة
|
| هون بنتحقق من الشكل والعدد بس، وبنخزّن keep زي ما هو؛ وقت التطبيق بيرجع
| للمنتج بالحدث subscription.changed وهو بيوقف الباقي.
|
*/
final class KeepSelection
{
    public const KINDS = ['users', 'branches', 'warehouses'];

    /**
     * @param  array<string,int>  $target  الحدود الجديدة
     * @param  array<string,mixed>|null  $usage
     * @return array<string, list<int|string>>|null
     */
    public static function validate(array $target, mixed $keep, ?array $usage): ?array
    {
        $out = [];
        $keep = is_array($keep) ? $keep : [];

        foreach (self::KINDS as $kind) {
            $limit = (int) ($target[$kind] ?? 0);
            $used = (int) ($usage[$kind] ?? 0);
            $chosen = $keep[$kind] ?? null;

            if ($chosen === null) {
                if ($used > $limit) {
                    throw ValidationException::withMessages(["keep.{$kind}" => "Choose which {$kind} stay active (at most {$limit})."]);
                }

                continue;
            }

            if (! is_array($chosen) || array_filter($chosen, fn ($v) => ! is_int($v) && ! is_string($v)) !== []) {
                throw ValidationException::withMessages(["keep.{$kind}" => "keep.{$kind} must be a list of ids."]);
            }

            $chosen = array_values(array_unique($chosen));

            if (count($chosen) > $limit) {
                throw ValidationException::withMessages(["keep.{$kind}" => "At most {$limit} {$kind} can stay active."]);
            }

            $out[$kind] = $chosen;
        }

        return $out === [] ? null : $out;
    }
}
