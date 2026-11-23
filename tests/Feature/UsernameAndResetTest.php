<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MailConfig;
use App\Services\SettingsService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class UsernameAndResetTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $o = []): User
    {
        return User::factory()->create($o + ['username' => 'rahim', 'password' => 'secret-pass-123']);
    }

    private function mailOn(): void
    {
        config(['mail.default' => 'smtp']); // anything but log/array counts as "email is set up"
    }

    public function test_login_with_username_email_and_the_old_email_field(): void
    {
        $u = $this->user();

        $this->post('/admin/login', ['login' => 'rahim', 'password' => 'secret-pass-123'])->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'));
        $this->post('/admin/login', ['login' => 'RAHIM', 'password' => 'secret-pass-123'])->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'));
        $this->post('/admin/login', ['login' => $u->email, 'password' => 'secret-pass-123'])->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'));
        $this->post('/admin/login', ['email' => $u->email, 'password' => 'secret-pass-123'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_username_or_inactive_account_gets_the_same_generic_error(): void
    {
        $this->user();
        $this->user(['username' => 'off', 'email' => 'off@example.com', 'is_active' => false]);

        $this->from('/admin/login')->post('/admin/login', ['login' => 'nobody', 'password' => 'x'])->assertSessionHasErrors('login');
        $this->from('/admin/login')->post('/admin/login', ['login' => 'off', 'password' => 'secret-pass-123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_admin_manages_usernames_with_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $payload = ['name' => 'নতুন', 'email' => 'new@example.com', 'username' => 'New.User', 'role' => 'reporter', 'password' => 'a-long-password-1', 'is_active' => 1];

        $this->actingAs($admin)->post(route('admin.users.store'), $payload)->assertRedirect(route('admin.users.index'));
        $this->assertSame('new.user', User::where('email', 'new@example.com')->value('username'), 'stored in lower case');

        $this->actingAs($admin)->post(route('admin.users.store'), ['email' => 'other@example.com', 'username' => 'NEW.user'] + $payload)->assertSessionHasErrors('username');
        foreach (['ab', 'has space', 'bad@name', '-start'] as $bad) {
            $this->actingAs($admin)->post(route('admin.users.store'), ['email' => 'x'.md5($bad).'@example.com', 'username' => $bad] + $payload)->assertSessionHasErrors('username');
        }
    }

    public function test_reset_link_is_sent_for_email_or_username_and_never_reveals_accounts(): void
    {
        Notification::fake();
        $this->mailOn();
        $u = $this->user();

        $this->post(route('password.email'), ['login' => 'rahim'])->assertSessionHas('status');
        Notification::assertSentTo($u, ResetPassword::class);

        $same = $this->post(route('password.email'), ['login' => 'ghost'])->getSession()->get('status');
        $this->assertNotEmpty($same);
        Notification::assertSentToTimes($u, ResetPassword::class, 1);
    }

    public function test_inactive_staff_get_no_reset_mail_and_dummy_mailer_is_reported(): void
    {
        Notification::fake();
        $this->mailOn();
        $off = $this->user(['is_active' => false]);
        $this->post(route('password.email'), ['login' => $off->email]);
        Notification::assertNothingSent();

        config(['mail.default' => 'log']);
        $this->get(route('password.request'))->assertSee('ইমেইল পাঠানো চালু করা হয়নি');
        $this->assertFalse(MailConfig::ready());
    }

    public function test_full_reset_flow_changes_the_password_and_the_token_works_once(): void
    {
        $u = $this->user();
        $token = Password::broker()->createToken($u);

        $this->get(route('password.reset', ['token' => $token, 'email' => $u->email]))->assertOk()->assertSee($token);

        $this->post(route('password.store'), ['token' => $token, 'email' => $u->email, 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9'])
            ->assertRedirect(route('login'));
        $this->post('/admin/login', ['login' => 'rahim', 'password' => 'brand-new-pass-9'])->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'));

        $this->post(route('password.store'), ['token' => $token, 'email' => $u->email, 'password' => 'another-pass-123', 'password_confirmation' => 'another-pass-123'])
            ->assertSessionHasErrors('email');
    }

    public function test_reset_rejects_bad_token_and_weak_password(): void
    {
        $u = $this->user();
        $token = Password::broker()->createToken($u);

        $this->post(route('password.store'), ['token' => 'wrong', 'email' => $u->email, 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9'])->assertSessionHasErrors('email');
        $this->post(route('password.store'), ['token' => $token, 'email' => $u->email, 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post(route('password.store'), ['token' => $token, 'email' => $u->email, 'password' => 'brand-new-pass-9', 'password_confirmation' => 'different-pass-9'])->assertSessionHasErrors('password');
    }

    public function test_smtp_settings_override_the_mailer(): void
    {
        app(SettingsService::class)->setMany(['mail_host' => 'mail.example.com', 'mail_port' => 465, 'mail_encryption' => 'ssl', 'mail_username' => 'news@example.com', 'mail_password' => 'pw']);
        $this->assertTrue(MailConfig::ready());

        MailConfig::apply();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('mail.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame('news@example.com', config('mail.from.address'));
    }

    public function test_password_boxes_get_the_toggle_script_and_forms_have_the_new_fields(): void
    {
        $this->get('/admin/login')->assertSee('passfield.js', false)->assertSee('name="login"', false)->assertSee('পাসওয়ার্ড ভুলে গেছেন?');
        $this->get(route('password.request'))->assertSee('passfield.js', false);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.users.create'))->assertSee('name="username"', false);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('passfield.js', false);
    }

    public function test_cli_reset_password_command(): void
    {
        $u = $this->user(['is_active' => false]);

        $this->artisan('portal:reset-password', ['login' => 'rahim', '--password' => 'cli-new-password-1'])->assertSuccessful();
        $u->refresh();
        $this->assertTrue($u->is_active);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('cli-new-password-1', $u->password));

        $this->artisan('portal:reset-password', ['login' => 'nobody'])->assertFailed();
        $this->artisan('portal:reset-password', ['login' => 'rahim', '--password' => 'short'])->assertFailed();
    }
}
