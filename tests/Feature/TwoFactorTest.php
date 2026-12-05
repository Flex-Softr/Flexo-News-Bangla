<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_matches_the_rfc_6238_test_vector(): void
    {
        // secret "12345678901234567890" in base32; 59s -> 94287082 -> last six digits 287082
        $this->assertSame('287082', (new Totp)->code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59));
    }

    public function test_login_needs_the_code_once_two_factor_is_on(): void
    {
        $totp = new Totp;
        $secret = $totp->newSecret();
        $user = User::factory()->create(['role' => 'admin', 'username' => 'boss', 'password' => 'correct-horse-123']);
        $user->forceFill(['two_factor_secret' => Crypt::encryptString($secret), 'two_factor_confirmed_at' => now(), 'two_factor_recovery' => Crypt::encryptString('[]')])->save();

        $this->post('/admin/login', ['login' => 'boss', 'password' => 'correct-horse-123'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get('/admin')->assertRedirect();

        $this->post('/admin/two-step', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/admin/two-step', ['code' => $totp->code($secret)])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_can_turn_it_on_and_gets_backup_codes(): void
    {
        $totp = new Totp;
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user)->post(route('admin.two-factor.start'))->assertRedirect();
        $secret = Crypt::decryptString($user->fresh()->two_factor_secret);

        $this->post(route('admin.two-factor.confirm'), ['code' => '111111'])->assertSessionHasErrors('code');
        $this->post(route('admin.two-factor.confirm'), ['code' => $totp->code($secret)])->assertSessionHas('recovery_codes');
        $this->assertTrue($user->fresh()->hasTwoFactor());

        $this->post(route('admin.two-factor.disable'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->hasTwoFactor());
    }
}
