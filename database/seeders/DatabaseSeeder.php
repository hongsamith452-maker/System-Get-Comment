<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('products')->truncate();

        DB::table('products')->insert([
            ['code' => 'P01', 'name' => 'Red Evening Dress',   'description' => 'Sizes S/M/L/XL', 'price' => 25.00, 'stock' => 50, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'P02', 'name' => 'Blue Leather Bag',    'description' => 'Genuine leather', 'price' => 18.00, 'stock' => 30, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'P03', 'name' => 'White Sneakers',      'description' => 'EU 36-42',        'price' => 35.00, 'stock' => 40, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'P04', 'name' => 'Silk Scarf',          'description' => '100% silk',       'price' => 12.00, 'stock' => 100,'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'P05', 'name' => 'Gold Earrings',       'description' => '18k gold plated', 'price' => 22.00, 'stock' => 25, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'P06', 'name' => 'Sunglasses UV400',    'description' => 'Polarized UV400', 'price' => 15.00, 'stock' => 60, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->command->info('✅ 6 products seeded!');
    }
}
