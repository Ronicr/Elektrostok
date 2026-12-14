<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Laptop & Komputer' => 'Laptop, printer, dan perangkat komputer',
            'Smartphone & Tablet' => 'Telepon pintar dan tablet',
            'Televisi & Monitor' => 'Smart TV, LED TV, dan monitor komputer',
            'Audio & Speaker' => 'Speaker, headphone, dan earbuds',
            'Peralatan Dapur' => 'Rice cooker, air fryer, microwave, blender',
            'Peralatan Rumah Tangga' => 'Mesin cuci, kulkas, kipas angin, AC',
            'Aksesoris & Periferal' => 'Mouse, keyboard, charger, power bank, flashdisk',
            'Jaringan & Perangkat Pintar' => 'Router, CCTV, dan smart home',
        ];

        foreach ($categories as $name => $description) {
            Category::firstOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
