<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodDiaryEntry extends Model
{
    protected $primaryKey = 'entry_id';

    protected $fillable = [
        'user_id',
        'food_id',
        'meal_type',
        'serving_amount',
        'entry_date',
        'calories_consumed',
        'protein_consumed',
        'carbs_consumed',
        'fat_consumed',
    ];

    protected function casts(): array
    {
        return [
            'serving_amount' => 'decimal:2',
            'entry_date' => 'date',
            'calories_consumed' => 'decimal:2',
            'protein_consumed' => 'decimal:2',
            'carbs_consumed' => 'decimal:2',
            'fat_consumed' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function foodItem(): BelongsTo
    {
        return $this->belongsTo(FoodItem::class, 'food_id');
    }

    // Calculate nutrition values based on serving amount
    public static function calculateNutrition(FoodItem $foodItem, float $servingAmount): array
    {
        return [
            'calories_consumed' => $foodItem->calories_per_serving * $servingAmount,
            'protein_consumed' => $foodItem->protein_per_serving * $servingAmount,
            'carbs_consumed' => $foodItem->carbs_per_serving * $servingAmount,
            'fat_consumed' => $foodItem->fat_per_serving * $servingAmount,
        ];
    }
}
