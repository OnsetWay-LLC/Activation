<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/*
| زوج مفاتيح RSA لتوقيع التراخيص. الخاص بيضل عند خدمة التفعيل بس؛
| العام بينحط عند كل منتج (أو بينجاب من GET /api/product/v1/license/public-key).
| تدوير المفتاح بيبطل كل التراخيص القديمة — المنتجات لازم تاخد العام الجديد.
*/
class GenerateLicenseKeys extends Command
{
    protected $signature = 'license:keys {--force : Replace existing keys (invalidates issued licenses)} {--bits=2048}';

    protected $description = 'Generate the RSA key pair used to sign product licenses.';

    public function handle(): int
    {
        $private = (string) config('activation.license.private_key_path');
        $public = (string) config('activation.license.public_key_path');

        if ((is_file($private) || is_file($public)) && ! $this->option('force')) {
            $this->warn('License keys already exist. Use --force to replace them (all issued licenses become invalid).');

            return self::FAILURE;
        }

        $bits = max(2048, (int) $this->option('bits'));
        [$key, $privatePem, $errors] = $this->generate($bits);

        if ($key === null) {
            $this->error('OpenSSL could not generate the key pair.');
            foreach ($errors as $error) {
                $this->line("  {$error}");
            }

            return self::FAILURE;
        }

        foreach ([$private, $public] as $path) {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0700, true);
            }
        }

        file_put_contents($private, $privatePem);
        chmod($private, 0600);
        file_put_contents($public, openssl_pkey_get_details($key)['key']);

        $this->info("Private key: {$private}");
        $this->info("Public key:  {$public}");

        return self::SUCCESS;
    }

    /*
    | على Windows، PHP ما بيلاقي openssl.cnf لحاله (OPENSSL_CONF فاضي)،
    | فـ openssl_pkey_new بيفشل. منجرّب بالترتيب: الإعداد الافتراضي،
    | ثم ملف openssl.cnf جنب PHP (extras/ssl)، ثم ملف إعداد مؤقت بسيط.
    |
    | @return array{0: \OpenSSLAsymmetricKey|null, 1: string, 2: list<string>}
    */
    private function generate(int $bits): array
    {
        $errors = [];
        $temp = null;

        $candidates = [null];
        $php = dirname(PHP_BINARY);
        foreach ([
            getenv('OPENSSL_CONF') ?: null,
            $php . '/extras/ssl/openssl.cnf',
            $php . '/extras/openssl/openssl.cnf',      // XAMPP
            $php . '/../apache/conf/openssl.cnf',      // XAMPP
            $php . '/../extras/ssl/openssl.cnf',
        ] as $path) {
            if ($path && is_file($path)) {
                $candidates[] = $path;
            }
        }

        $temp = tempnam(sys_get_temp_dir(), 'lic');
        file_put_contents($temp, "[ req ]\ndistinguished_name = req_dn\n[ req_dn ]\n");
        $candidates[] = $temp;

        try {
            foreach ($candidates as $config) {
                $options = ['private_key_bits' => $bits, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
                if ($config !== null) {
                    $options['config'] = $config;
                }

                $key = openssl_pkey_new($options);
                if ($key === false) {
                    $errors[] = ($config ?? 'default config') . ': key generation failed';
                } elseif (openssl_pkey_export($key, $pem, null, $options)) {
                    return [$key, $pem, []];
                } else {
                    $errors[] = ($config ?? 'default config') . ': key export failed';
                }

                while (($message = openssl_error_string()) !== false) {
                    $errors[] = ($config ?? 'default config') . ': ' . $message;
                }
            }
        } finally {
            if ($temp && is_file($temp)) {
                @unlink($temp);
            }
        }

        return [null, '', $errors];
    }
}
