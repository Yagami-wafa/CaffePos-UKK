<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@cafepos.test'],
            ['name' => 'Pemilik Cafe', 'password' => Hash::make('password'), 'role' => 'admin']
        );
        User::query()->updateOrCreate(
            ['email' => 'kasir@cafepos.test'],
            ['name' => 'Kasir Cafe', 'password' => Hash::make('password'), 'role' => 'cashier']
        );

        $products = [
            ['name' => 'Es Kopi Susu', 'category' => 'Kopi', 'price' => 18000, 'description' => 'Espresso, susu segar, gula aren', 'image' => 'photo-1461023058943-07fcbe16d735'],
            ['name' => 'Matcha Latte', 'category' => 'Non Kopi', 'price' => 22000, 'description' => 'Matcha premium dan susu creamy', 'image' => 'photo-1515823064-d6e0c04616a7'],
            ['name' => 'Americano', 'category' => 'Kopi', 'price' => 16000, 'description' => 'Double espresso dengan air mineral', 'image' => 'photo-1510707577719-ae7c14805e3a'],
            ['name' => 'Cappuccino', 'category' => 'Kopi', 'price' => 20000, 'description' => 'Espresso dengan foam susu lembut', 'image' => 'photo-1572442388796-11668a67e53d'],
            ['name' => 'Thai Tea', 'category' => 'Teh', 'price' => 16000, 'description' => 'Teh Thailand dengan susu pilihan', 'image' => 'photo-1558857563-b371033873b8'],
            ['name' => 'Chocolate', 'category' => 'Non Kopi', 'price' => 18000, 'description' => 'Cokelat Belgia hangat atau dingin', 'image' => 'photo-1542990253-0b8be8a1f0e4'],
            ['name' => 'Croissant', 'category' => 'Makanan', 'price' => 15000, 'description' => 'Pastry renyah, dipanggang setiap pagi', 'image' => 'photo-1555507036-ab1f4038808a'],
            ['name' => 'Brownies', 'category' => 'Makanan', 'price' => 12000, 'description' => 'Fudgy brownies dengan dark chocolate', 'image' => 'photo-1606313564200-e75d5e30476c'],
        ];

        foreach ($products as $product) {
            Product::query()->firstOrCreate(
                ['name' => $product['name']],
                [...$product, 'stock' => 20]
            );
        }
    }
}
