<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_register(): void
    {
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
        $response->assertRedirect('/');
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

        $this->actingAs($seller)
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
        $response->assertRedirect('/seller/dashboard');
    }
}
