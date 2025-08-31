<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\FoodController;
use App\Http\Controllers\Api\ExerciseController;
use App\Http\Controllers\Api\DashboardController;

// Public routes (no authentication required)
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

// Protected routes (require authentication)
Route::middleware('session.auth')->group(function () {
    
    // Authentication
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });

    // User Management
    Route::prefix('user')->group(function () {
        Route::get('profile', [UserController::class, 'getProfile']);
        Route::put('profile', [UserController::class, 'updateProfile']);
        Route::get('goals', [UserController::class, 'getGoals']);
        Route::post('goals', [UserController::class, 'createGoal']);
        Route::put('goals/{id}', [UserController::class, 'updateGoal']);
        Route::get('weight-checkins', [UserController::class, 'getWeightCheckins']);
        Route::post('weight-checkins', [UserController::class, 'addWeightCheckin']);
        Route::put('weight-checkins/{id}', [UserController::class, 'updateWeightCheckin']);
        Route::delete('weight-checkins/{id}', [UserController::class, 'deleteWeightCheckin']);
        Route::get('notifications', [UserController::class, 'getNotifications']);
        Route::put('notifications/{id}/read', [UserController::class, 'markNotificationRead']);
    });

    // Food Management
    Route::prefix('food')->group(function () {
        Route::get('categories', [FoodController::class, 'getCategories']);
        Route::get('items/search', [FoodController::class, 'searchFoodItems']);
        Route::get('items/{id}', [FoodController::class, 'getFoodItem']);
        Route::post('items', [FoodController::class, 'createFoodItem']);
        
        // Food Diary
        Route::get('diary', [FoodController::class, 'getFoodDiary']);
        Route::post('diary', [FoodController::class, 'addFoodDiaryEntry']);
        Route::put('diary/{id}', [FoodController::class, 'updateFoodDiaryEntry']);
        Route::delete('diary/{id}', [FoodController::class, 'deleteFoodDiaryEntry']);
        
        // Quick Food Entries
        Route::post('quick', [FoodController::class, 'addQuickFoodEntry']);
    });

    // Exercise Management
    Route::prefix('exercise')->group(function () {
        Route::get('categories', [ExerciseController::class, 'getCategories']);
        Route::get('database/search', [ExerciseController::class, 'searchExercises']);
        Route::get('database/{id}', [ExerciseController::class, 'getExercise']);
        Route::post('database', [ExerciseController::class, 'createExercise']);
        
        // Cardio Exercises
        Route::get('cardio', [ExerciseController::class, 'getCardioEntries']);
        Route::post('cardio', [ExerciseController::class, 'addCardioEntry']);
        Route::put('cardio/{id}', [ExerciseController::class, 'updateCardioEntry']);
        Route::delete('cardio/{id}', [ExerciseController::class, 'deleteCardioEntry']);
        
        // Strength Exercises
        Route::get('strength', [ExerciseController::class, 'getStrengthEntries']);
        Route::post('strength', [ExerciseController::class, 'addStrengthEntry']);
        Route::put('strength/{id}', [ExerciseController::class, 'updateStrengthEntry']);
        Route::delete('strength/{id}', [ExerciseController::class, 'deleteStrengthEntry']);
        
        // Quick Exercise Entries
        Route::post('quick', [ExerciseController::class, 'addQuickExerciseEntry']);
    });

    // Dashboard & Analytics
    Route::prefix('dashboard')->group(function () {
        Route::get('overview', [DashboardController::class, 'getOverview']);
        Route::get('progress', [DashboardController::class, 'getProgress']);
        Route::get('nutrition-summary', [DashboardController::class, 'getNutritionSummary']);
        Route::get('exercise-summary', [DashboardController::class, 'getExerciseSummary']);
    });

    // Admin routes
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('users', [UserController::class, 'getAllUsers']);
        Route::put('users/{id}/status', [UserController::class, 'updateUserStatus']);
        Route::get('food-items/pending', [FoodController::class, 'getPendingFoodItems']);
        Route::put('food-items/{id}/verify', [FoodController::class, 'verifyFoodItem']);
        Route::get('exercises/pending', [ExerciseController::class, 'getPendingExercises']);
        Route::put('exercises/{id}/verify', [ExerciseController::class, 'verifyExercise']);
        Route::get('analytics', [DashboardController::class, 'getAdminAnalytics']);
    });
});