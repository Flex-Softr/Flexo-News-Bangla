<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production-safe: only creates the default categories and the first admin.
 * Demo articles are NOT seeded here; run them explicitly on a dev machine:
 *     php artisan db:seed --class=DemoContentSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
