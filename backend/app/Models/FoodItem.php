<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodItem extends Model
{
    protected $primaryKey = 'food_id';

    protected $fillable = [
        'food_name',
        'brand',
        'category_id',
        'serving_size',
        'serving_unit',
        'calories_per_serving',
        'protein_per_serving',
        'carbs_per_serving',
        'fat_per_serving',
        'fiber_per_serving',
        'is_verified',
        'is_public',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'calories_per_serving' => 'decimal:2',
            'protein_per_serving' => 'decimal:2',
            'carbs_per_serving' => 'decimal:2',
            'fat_per_serving' => 'decimal:2',
            'fiber_per_serving' => 'decimal:2',
            'is_verified' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function diaryEntries(): HasMany
    {
        return $this->hasMany(FoodDiaryEntry::class, 'food_id');
    }
}
