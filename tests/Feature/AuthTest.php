<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_staff_can_log_in_and_out(): void
    {
        $user = User::factory()->editor()->create(['password' => 'secret-pass-123']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'secret-pass-123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('admin.logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->from('/admin/login')->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_staff_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create(['password' => 'secret-pass-123']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'secret-pass-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user)->get('/admin')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password-123']);

        $this->actingAs($user)->put(route('admin.password.update'), [
            'current_password' => 'old-password-123',
            'password' => 'brand-new-pass-456',
            'password_confirmation' => 'brand-new-pass-456',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(\Hash::check('brand-new-pass-456', $user->fresh()->password));
    }
}
