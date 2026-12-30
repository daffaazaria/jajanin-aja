<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoPwaAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_and_pwa_files_are_available(): void
    {
        Restaurant::factory()->create(['slug' => 'resto-sitemap', 'is_active' => true]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('resto-sitemap');
        $this->get('/manifest.json')->assertOk()->assertSee('Jajanin Aja');
        $this->get('/sw.js')->assertOk()->assertSee('self.addEventListener');
    }

    public function test_buyer_can_export_and_delete_account(): void
    {
        $buyer = User::factory()->create([
            'role' => 'buyer',
            'password' => 'password',
        ]);

        $this->actingAs($buyer)
            ->get(route('account.export'))
            ->assertOk()
            ->assertJsonPath('user.email', $buyer->email);

        $this->delete(route('account.destroy'), ['password' => 'password'])
            ->assertRedirect(route('restaurants.index'));
        $this->assertDatabaseMissing('users', ['id' => $buyer->id]);
    }
}
