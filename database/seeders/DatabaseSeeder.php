<?php

namespace Database\Seeders;

use Database\Seeders\ProjectAdmin\AdminRbacSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /* صلاحيات وأدوار لوحة الإدارة — idempotent. */
    public function run(): void
    {
        $this->call(AdminRbacSeeder::class);
    }
}
