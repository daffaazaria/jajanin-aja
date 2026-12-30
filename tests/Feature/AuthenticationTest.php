<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FALaravel\Facade as Google2FA;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_register(): void
    {
        Notification::fake();
        $response = $this->post('/register', [
            'name' => 'Pembeli Baru',
            'email' => 'buyer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'buyer@example.com',
            'role' => 'buyer',
        ]);
        $response->assertRedirect(route('verification.notice'));
        Notification::assertSentTo(
            User::where('email', 'buyer@example.com')->firstOrFail(),
            VerifyEmail::class,
        );
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'buyer@example.com',
            'password' => 'password',
            'role' => 'buyer',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_seller_dashboard_requires_seller_role(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)
            ->get('/seller/dashboard')
            ->assertForbidden();

        $this->actingAsWithTwoFactor($seller)
            ->get('/seller/dashboard')
            ->assertOk();
    }

    public function test_registration_requires_unique_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => 'Pembeli',
            'email' => 'taken@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_seller_can_register_with_restaurant(): void
    {
        $this->get('/register/restaurant')->assertOk();

        $response = $this->post('/register/restaurant', [
            'owner_name' => 'Pemilik Warung',
            'phone' => '081234567890',
            'email' => 'seller@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'restaurant_name' => 'Warung Baru',
            'restaurant_address' => 'Jl. Kampus 123',
            'restaurant_description' => 'Makanan rumahan',
            'pickup_instructions' => 'Ambil di kasir',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'seller@example.com',
            'role' => 'seller',
        ]);
        $this->assertDatabaseHas('restaurants', [
            'name' => 'Warung Baru',
            'address' => 'Jl. Kampus 123',
            'phone' => '081234567890',
            'is_active' => false,
            'is_open' => false,
        ]);
        $response->assertRedirect(route('verification.notice'));
    }

    public function test_account_locks_after_five_failed_login_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'locked@example.com',
            'password' => 'password',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $this->assertNotNull($user->fresh()->locked_until);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    public function test_seller_can_enable_two_factor_and_authenticate_with_otp(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $this->actingAs($seller)
            ->get(route('two-factor.setup'))
            ->assertOk();

        $secret = session('two_factor_secret');
        $this->post(route('two-factor.confirm'), [
            'one_time_password' => Google2FA::getCurrentOtp($secret),
        ])->assertRedirect(route('two-factor.setup'));

        $this->assertNotNull($seller->fresh()->google2fa_secret);

        $this->actingAs($seller)
            ->withSession(['two_factor_passed' => false])
            ->get(route('seller.dashboard'))
            ->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.authenticate'), [
            'one_time_password' => Google2FA::getCurrentOtp($seller->fresh()->google2fa_secret),
        ])->assertRedirect(route('seller.dashboard'));

        $this->assertTrue(session('two_factor_passed'));
    }

    private function actingAsWithTwoFactor(User $user): static
    {
        $user->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $this->actingAs($user)->withSession(['two_factor_passed' => true]);
    }
}
