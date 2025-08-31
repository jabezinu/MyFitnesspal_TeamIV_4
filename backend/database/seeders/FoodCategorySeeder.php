<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FoodCategory;

class FoodCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['category_name' => 'Fruits', 'description' => 'Fresh and dried fruits'],
            ['category_name' => 'Vegetables', 'description' => 'Fresh and cooked vegetables'],
            ['category_name' => 'Proteins', 'description' => 'Meat, fish, poultry, and plant proteins'],
            ['category_name' => 'Grains', 'description' => 'Rice, bread, pasta, and cereals'],
            ['category_name' => 'Dairy', 'description' => 'Milk, cheese, yogurt, and dairy products'],
            ['category_name' => 'Nuts & Seeds', 'description' => 'Nuts, seeds, and nut butters'],
            ['category_name' => 'Beverages', 'description' => 'Drinks and liquid calories'],
            ['category_name' => 'Snacks', 'description' => 'Processed snacks and treats'],
            ['category_name' => 'Oils & Fats', 'description' => 'Cooking oils, butter, and fats'],
            ['category_name' => 'Condiments', 'description' => 'Sauces, dressings, and seasonings'],
        ];

        foreach ($categories as $category) {
            FoodCategory::create($category);
        }
    }
}