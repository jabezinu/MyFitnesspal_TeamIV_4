<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserGoal extends Model
{
    protected $primaryKey = 'goal_id';

    protected $fillable = [
        'user_id',
        'daily_calories_target',
        'daily_protein_target',
        'daily_carbs_target',
        'daily_fat_target',
        'weight_goal_kg',
        'goal_type',
        'target_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'daily_calories_target' => 'integer',
            'daily_protein_target' => 'decimal:2',
            'daily_carbs_target' => 'decimal:2',
            'daily_fat_target' => 'decimal:2',
            'weight_goal_kg' => 'decimal:2',
            'target_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
