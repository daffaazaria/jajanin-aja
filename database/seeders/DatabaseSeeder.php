<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'role' => 'buyer',
            ],
        );

        $seller = User::firstOrCreate(
            ['email' => 'seller@jajaninaja.test'],
            [
                'name' => 'Penjual Demo',
                'password' => Hash::make('password'),
                'role' => 'seller',
            ],
        );

        User::firstOrCreate(
            ['email' => 'admin@jajaninaja.test'],
            [
                'name' => 'Admin Jajanin Aja',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ],
        );

        $categories = collect([
            ['name' => 'Nasi & Lauk', 'slug' => 'nasi-lauk'],
            ['name' => 'Ayam', 'slug' => 'ayam'],
            ['name' => 'Mie & Bakso', 'slug' => 'mie-bakso'],
            ['name' => 'Minuman', 'slug' => 'minuman'],
        ])->mapWithKeys(function (array $category): array {
            $model = Category::firstOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name']],
            );

            return [$category['slug'] => $model];
        });

        $restaurants = [
            [
                'name' => 'Warung Nasi Bu Rina',
                'slug' => 'warung-nasi-bu-rina',
                'description' => 'Masakan rumahan hangat dengan lauk pilihan setiap hari.',
                'address' => 'Area kampus',
                'pickup_instructions' => 'Sebutkan nama dan nomor pesanan saat mengambil.',
                'menu' => [
                    ['name' => 'Nasi Ayam Kecap', 'category' => 'nasi-lauk', 'price' => 18000],
                    ['name' => 'Ayam Goreng Lengkuas', 'category' => 'ayam', 'price' => 22000],
                    ['name' => 'Es Teh Manis', 'category' => 'minuman', 'price' => 5000],
                ],
            ],
            [
                'name' => 'Dapur Mie Kampus',
                'slug' => 'dapur-mie-kampus',
                'description' => 'Mie dan bakso hangat yang dibuat setelah dipesan.',
                'address' => 'Area kampus',
                'pickup_instructions' => 'Pesanan diambil di meja pickup depan.',
                'menu' => [
                    ['name' => 'Mie Ayam Bakso', 'category' => 'mie-bakso', 'price' => 20000],
                    ['name' => 'Bakso Kuah', 'category' => 'mie-bakso', 'price' => 18000],
                    ['name' => 'Es Jeruk', 'category' => 'minuman', 'price' => 7000],
                ],
            ],
            [
                'name' => 'Ayam Sambal Hijau',
                'slug' => 'ayam-sambal-hijau',
                'description' => 'Ayam dan sambal rumahan dengan tingkat pedas pilihan.',
                'address' => 'Area kampus',
                'pickup_instructions' => 'Tunjukkan detail pesanan kepada kasir.',
                'menu' => [
                    ['name' => 'Nasi Ayam Sambal Hijau', 'category' => 'ayam', 'price' => 23000],
                    ['name' => 'Nasi Telur Sambal', 'category' => 'nasi-lauk', 'price' => 16000],
                    ['name' => 'Air Mineral', 'category' => 'minuman', 'price' => 4000],
                ],
            ],
        ];

        foreach ($restaurants as $restaurantData) {
            $restaurant = Restaurant::firstOrCreate(
                ['slug' => $restaurantData['slug']],
                [
                    'name' => $restaurantData['name'],
                    'description' => $restaurantData['description'],
                    'address' => $restaurantData['address'],
                    'pickup_instructions' => $restaurantData['pickup_instructions'],
                    'owner_id' => $seller->id,
                ],
            );

            foreach ($restaurantData['menu'] as $menuItem) {
                MenuItem::firstOrCreate(
                    [
                        'restaurant_id' => $restaurant->id,
                        'name' => $menuItem['name'],
                    ],
                    [
                        'category_id' => $categories[$menuItem['category']]->id,
                        'description' => null,
                        'price' => $menuItem['price'],
                        'is_available' => true,
                    ],
                );
            }
        }
    }
}
