<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Last-resort password reset when nobody can log in and email is not set up (cPanel -> Terminal). */
class ResetStaffPassword extends Command
{
    protected $signature = 'portal:reset-password {login : email or username} {--password= : new password (random if omitted)}';

    protected $description = 'Set a new password for a staff account (and activate it)';

    public function handle(): int
    {
        $login = trim((string) $this->argument('login'));
        $user = User::query()->where(str_contains($login, '@') ? 'email' : 'username', str_contains($login, '@') ? $login : strtolower($login))->first();

        if (! $user) {
            $this->error('এই ইমেইল/ইউজারনেমে কোনো স্টাফ নেই।');

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: Str::password(14, symbols: false));
        if (strlen($password) < 10) {
            $this->error('পাসওয়ার্ড অন্তত ১০ অক্ষরের হতে হবে।');

            return self::FAILURE;
        }

        $user->forceFill(['password' => $password, 'is_active' => true, 'remember_token' => Str::random(60)])->save();
        $this->info("{$user->name} ({$user->username}) এর নতুন পাসওয়ার্ড: {$password}");

        return self::SUCCESS;
    }
}
