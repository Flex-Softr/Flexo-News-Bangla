<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Creates the first admin from ADMIN_* values in .env (see config/portal.php). */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = config('portal.admin');

        if (blank($cfg['password'])) {
            $this->command?->warn('ADMIN_PASSWORD is empty in .env - admin user NOT created.');

            return;
        }

        User::updateOrCreate(
            ['email' => $cfg['email']],
            [
                'name' => $cfg['name'],
                'username' => $cfg['username'] ?? 'admin',
                'password' => $cfg['password'],
                'role' => UserRole::Admin->value,
                'is_active' => true,
            ],
        );
    }
}
