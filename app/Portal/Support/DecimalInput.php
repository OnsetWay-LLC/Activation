<?php

namespace App\Portal\Support;

/*
|--------------------------------------------------------------------------
| أرقام الإدخال العشرية — صيغة عادية بس (بلا صيغة علمية)
|--------------------------------------------------------------------------
|
| قاعدة «numeric» بلارافيل و is_numeric() بيقبلوا "1e3" و "2.32e1"، وJSON
| بيوصّل 0.0000001 كـ float بيصير "1.0E-7". دوال bcmath ما بتقبل هالصيغ
| وبترمي ValueError (php.net/bcadd: «not a well-formed BCMath numeric
| string») ← 500 بدل 422.
|
| الحل حسب OWASP Input Validation: allowlist لصيغة الرقم + حدود الكمية.
|   RULE   ← للـcontrollers (نفس نمط طلبات نقل المخزون: 14 رقم + 6 كسور)
|   parse  ← للخدمات (دفاع تاني): بترجّع نص عشري نظيف أو null
|
*/
final class DecimalInput
{
    /** رقم موجب بصيغة عادية: لحد 14 خانة صحيحة و 6 عشرية. */
    public const RULE = 'regex:/^\d{1,14}(\.\d{1,6})?$/';

    /** نص عشري نظيف ("-12.5", "0.25", "7") أو null لو الصيغة مش رقم عادي. */
    public static function parse(mixed $value): ?string
    {
        if ($value === null || is_bool($value) || is_array($value) || is_object($value)) {
            return null;
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            if (! is_finite($value)) {
                return null;
            }

            /* float داخلي (حساب) ← تمثيل ثابت بلا أُس. */
            $text = sprintf('%.10F', $value);
        } else {
            $text = trim((string) $value);
        }

        if (preg_match('/^([+-]?)(\d*)(?:\.(\d*))?$/', $text, $m) !== 1 || ($m[2] === '' && ($m[3] ?? '') === '')) {
            return null;
        }

        $int = ltrim($m[2], '0');
        $frac = rtrim($m[3] ?? '', '0');
        $out = ($int === '' ? '0' : $int) . ($frac === '' ? '' : '.' . $frac);

        return $m[1] === '-' && $out !== '0' ? '-' . $out : $out;
    }
}
