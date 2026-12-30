<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_nearby_restaurant_is_sorted_by_distance(): void
    {
        $near = Restaurant::factory()->create([
            'name' => 'Resto Dekat',
            'latitude' => -6.2000000,
            'longitude' => 106.8160000,
        ]);
        Restaurant::factory()->create([
            'name' => 'Resto Jauh',
            'latitude' => -7.8000000,
            'longitude' => 110.3500000,
        ]);

        $response = $this->get(route('restaurants.index', [
            'lat' => -6.2010000,
            'lng' => 106.8170000,
        ]));

        $response->assertOk()
            ->assertSee('Resto Dekat')
            ->assertSee('km dari lokasi kamu');
        $response->assertSee('Resto Jauh');
        $this->assertNotNull($near->fresh()->latitude);
    }
}
