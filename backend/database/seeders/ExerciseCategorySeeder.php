<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ExerciseCategory;

class ExerciseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'category_name' => 'Running',
                'category_type' => 'cardiovascular',
                'description' => 'Running and jogging activities'
            ],
            [
                'category_name' => 'Weight Training',
                'category_type' => 'strength',
                'description' => 'Weightlifting and resistance training'
            ],
            [
                'category_name' => 'Cycling',
                'category_type' => 'cardiovascular',
                'description' => 'Bicycle riding and spinning'
            ],
            [
                'category_name' => 'Swimming',
                'category_type' => 'cardiovascular',
                'description' => 'Swimming and water activities'
            ],
            [
                'category_name' => 'Yoga',
                'category_type' => 'flexibility',
                'description' => 'Yoga and stretching exercises'
            ],
            [
                'category_name' => 'Team Sports',
                'category_type' => 'sports',
                'description' => 'Basketball, football, soccer, etc.'
            ],
            [
                'category_name' => 'Bodyweight',
                'category_type' => 'strength',
                'description' => 'Push-ups, pull-ups, and bodyweight exercises'
            ],
            [
                'category_name' => 'HIIT',
                'category_type' => 'cardiovascular',
                'description' => 'High-intensity interval training'
            ],
        ];

        foreach ($categories as $category) {
            ExerciseCategory::create($category);
        }
    }
}