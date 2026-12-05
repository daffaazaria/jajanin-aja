<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_lists_active_restaurants_and_filters_by_menu_category(): void
    {
        $riceCategory = Category::factory()->create(['name' => 'Nasi']);
        $drinkCategory = Category::factory()->create(['name' => 'Minuman']);
        $riceRestaurant = Restaurant::factory()->create(['name' => 'Warung Nasi Rina']);
        $drinkRestaurant = Restaurant::factory()->create(['name' => 'Kedai Segar']);
        Restaurant::factory()->create(['name' => 'Restoran Tersembunyi', 'is_active' => false]);

        MenuItem::factory()->for($riceRestaurant)->for($riceCategory)->create(['name' => 'Nasi Ayam']);
        MenuItem::factory()->for($drinkRestaurant)->for($drinkCategory)->create(['name' => 'Es Teh']);

        $this->get(route('restaurants.index'))
            ->assertOk()
            ->assertSee('Warung Nasi Rina')
            ->assertSee('Kedai Segar')
            ->assertDontSee('Restoran Tersembunyi');

        $this->get(route('restaurants.index', ['category' => $riceCategory->id]))
            ->assertOk()
            ->assertSee('Warung Nasi Rina')
            ->assertDontSee('Kedai Segar');
    }

    public function test_search_matches_restaurant_and_available_menu_names(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => 'Dapur Pagi']);
        $otherRestaurant = Restaurant::factory()->create(['name' => 'Kedai Sore']);

        MenuItem::factory()->for($restaurant)->create(['name' => 'Nasi Uduk']);
        MenuItem::factory()->for($otherRestaurant)->create(['name' => 'Mie Goreng']);

        $this->get(route('restaurants.index', ['q' => 'Nasi Uduk']))
            ->assertOk()
            ->assertSee('Dapur Pagi')
            ->assertDontSee('Kedai Sore');
    }

    public function test_restaurant_detail_shows_available_menu_items_only(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => 'Kantin Kampus']);
        $category = Category::factory()->create(['name' => 'Makanan']);
        MenuItem::factory()->for($restaurant)->for($category)->create([
            'name' => 'Ayam Bakar',
            'is_available' => true,
        ]);
        MenuItem::factory()->for($restaurant)->create([
            'name' => 'Menu Habis',
            'is_available' => false,
        ]);

        $this->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('Kantin Kampus')
            ->assertSee('Ayam Bakar')
            ->assertDontSee('Menu Habis');
    }

    public function test_inactive_restaurant_detail_is_not_publicly_accessible(): void
    {
        $restaurant = Restaurant::factory()->create(['is_active' => false]);

        $this->get(route('restaurants.show', $restaurant))
            ->assertNotFound();
    }
}
