<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\Product::create([
            'name'  => 'iPhone 15 Pro',
            'price' => 99900, // $999.00
            'stock' => 10,    // Only 10 available!
        ]);
    }
}
