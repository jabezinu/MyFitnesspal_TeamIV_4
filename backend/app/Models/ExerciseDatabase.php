<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExerciseDatabase extends Model
{
    protected $table = 'exercise_database';
    protected $primaryKey = 'exercise_id';

    protected $fillable = [
        'exercise_name',
        'category_id',
        'exercise_type',
        'calories_per_minute',
        'description',
        'instructions',
        'muscle_groups',
        'equipment_needed',
        'difficulty_level',
        'is_verified',
        'is_public',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'calories_per_minute' => 'decimal:2',
            'muscle_groups' => 'array',
            'is_verified' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExerciseCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function cardioEntries(): HasMany
    {
        return $this->hasMany(CardioExerciseEntry::class, 'exercise_id');
    }

    public function strengthEntries(): HasMany
    {
        return $this->hasMany(StrengthExerciseEntry::class, 'exercise_id');
    }
}
