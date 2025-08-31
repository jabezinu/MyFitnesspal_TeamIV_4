<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'email',
        'password_hash',
        'first_name',
        'last_name',
        'date_of_birth',
        'gender',
        'height_cm',
        'activity_level',
        'role',
        'is_active',
        'last_login',
        'failed_login_attempts',
        'account_locked_until',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'height_cm' => 'decimal:2',
            'is_active' => 'boolean',
            'last_login' => 'datetime',
            'failed_login_attempts' => 'integer',
            'account_locked_until' => 'datetime',
        ];
    }

    // Override the password attribute for Laravel Auth
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    // Relationships
    public function goals(): HasMany
    {
        return $this->hasMany(UserGoal::class, 'user_id');
    }

    public function activeGoal(): HasOne
    {
        return $this->hasOne(UserGoal::class, 'user_id')->where('is_active', true);
    }

    public function weightCheckins(): HasMany
    {
        return $this->hasMany(WeightCheckin::class, 'user_id');
    }

    public function foodDiaryEntries(): HasMany
    {
        return $this->hasMany(FoodDiaryEntry::class, 'user_id');
    }

    public function quickFoodEntries(): HasMany
    {
        return $this->hasMany(QuickFoodEntry::class, 'user_id');
    }

    public function cardioExerciseEntries(): HasMany
    {
        return $this->hasMany(CardioExerciseEntry::class, 'user_id');
    }

    public function strengthExerciseEntries(): HasMany
    {
        return $this->hasMany(StrengthExerciseEntry::class, 'user_id');
    }

    public function quickExerciseEntries(): HasMany
    {
        return $this->hasMany(QuickExerciseEntry::class, 'user_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class, 'user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'user_id');
    }

    public function createdFoodItems(): HasMany
    {
        return $this->hasMany(FoodItem::class, 'created_by_user_id');
    }

    public function createdExercises(): HasMany
    {
        return $this->hasMany(ExerciseDatabase::class, 'created_by_user_id');
    }

    // Helper methods
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAccountLocked(): bool
    {
        return $this->account_locked_until && $this->account_locked_until->isFuture();
    }

    public function calculateBMR(): float
    {
        // Mifflin-St Jeor Equation
        $age = $this->date_of_birth->age;
        $weight = $this->weightCheckins()->latest('checkin_date')->first()?->weight_kg ?? 70;
        
        if ($this->gender === 'male') {
            return (10 * $weight) + (6.25 * $this->height_cm) - (5 * $age) + 5;
        } else {
            return (10 * $weight) + (6.25 * $this->height_cm) - (5 * $age) - 161;
        }
    }

    public function calculateDailyCalories(): float
    {
        $bmr = $this->calculateBMR();
        
        $multipliers = [
            'sedentary' => 1.2,
            'lightly_active' => 1.375,
            'moderately_active' => 1.55,
            'very_active' => 1.725,
            'extremely_active' => 1.9,
        ];

        return $bmr * ($multipliers[$this->activity_level] ?? 1.2);
    }
}
